<?php

namespace App\Services\Almacen;

use App\Models\Cuenta;
use Carbon\CarbonInterface;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LogicException;

/**
 * Traslada stock de un producto (origen) a otro (destino), igual que el sistema anterior.
 *
 * En una sola transacción:
 *   1) lee y bloquea los dos productos con SELECT ... WITH LOCK;
 *   2) valida que sean productos distintos, con cantidades > 0 y stock suficiente en el origen;
 *   3) toma 3 NOREG de GENNROREG (DUAL = el primero);
 *   4) inserta las 3 líneas de LineasTraslado y comprueba que la suma de MONTO sea 0.
 * Solo se hace INSERT en REGISTRO: los triggers RECALCULO_R_* actualizan CUENTAS.CANTIDAD.
 */
class RegistrarTraslado
{
    public function __construct(private readonly ConnectionResolverInterface $db) {}

    /**
     * @return array{dual: int, noregs: list<int>, stock_origen: string, stock_destino: string}
     *
     * @throws ValidationException
     */
    public function ejecutar(
        int $noregOrigen,
        int $noregDestino,
        string $cantidadOrigen,
        string $cantidadDestino,
        string $usuario,
        CarbonInterface $fecha,
    ): array {
        if ($noregOrigen === $noregDestino) {
            throw ValidationException::withMessages(['destino' => 'El producto destino debe ser distinto del producto origen.']);
        }

        $cantidadOrigen = LineasTraslado::decimal($cantidadOrigen);
        $cantidadDestino = LineasTraslado::decimal($cantidadDestino);

        if (bccomp($cantidadOrigen, '0', 6) <= 0) {
            throw ValidationException::withMessages(['cantidad_origen' => 'La cantidad origen debe ser mayor que 0.']);
        }

        if (bccomp($cantidadDestino, '0', 6) <= 0) {
            throw ValidationException::withMessages(['cantidad_destino' => 'La cantidad destino debe ser mayor que 0.']);
        }

        $generador = config('inventario.generador', 'GENNROREG');
        $permitirNegativo = (bool) config('inventario.permitir_stock_negativo', false);
        $conexion = $this->db->connection('firebird');

        return $conexion->transaction(function () use ($conexion, $noregOrigen, $noregDestino, $cantidadOrigen, $cantidadDestino, $usuario, $fecha, $generador, $permitirNegativo) {
            // Bloquea siempre en el mismo orden (NOREG menor primero) para que dos traslados cruzados no se traben.
            $productos = [];
            foreach ([min($noregOrigen, $noregDestino), max($noregOrigen, $noregDestino)] as $noreg) {
                $productos[$noreg] = $conexion->selectOne(
                    'SELECT NOREG, LINK, ULINK, DETALLE, PRODUCTO, UNIDAD, PC, PV, PU, CANTIDAD, ESPRODUCTO FROM CUENTAS WHERE NOREG = ? WITH LOCK',
                    [$noreg]
                );
            }

            $origen = $productos[$noregOrigen];
            $destino = $productos[$noregDestino];

            if (! $origen || (int) $origen->ESPRODUCTO !== Cuenta::TIPO_PRODUCTO) {
                throw ValidationException::withMessages(['origen' => 'El producto origen no existe o no es un producto.']);
            }

            if (! $destino || (int) $destino->ESPRODUCTO !== Cuenta::TIPO_PRODUCTO) {
                throw ValidationException::withMessages(['destino' => 'El producto destino no existe o no es un producto.']);
            }

            $stockOrigen = LineasTraslado::decimal($origen->CANTIDAD);
            if (! $permitirNegativo && bccomp($stockOrigen, $cantidadOrigen, 6) < 0) {
                throw ValidationException::withMessages([
                    'cantidad_origen' => sprintf(
                        'Stock insuficiente en el origen: hay %s %s y quieres trasladar %s.',
                        LineasTraslado::cantidadTexto($stockOrigen),
                        trim((string) $origen->UNIDAD),
                        LineasTraslado::cantidadTexto($cantidadOrigen),
                    ),
                ]);
            }

            $noregs = [
                $this->siguienteNoreg($conexion, $generador),
                $this->siguienteNoreg($conexion, $generador),
                $this->siguienteNoreg($conexion, $generador),
            ];

            $lineas = LineasTraslado::construir((array) $origen, (array) $destino, $cantidadOrigen, $cantidadDestino, $noregs, $usuario, $fecha);

            // Regla contable: las líneas de un DUAL deben sumar MONTO = 0.
            if (bccomp(LineasTraslado::suma($lineas), '0', 6) !== 0) {
                throw new LogicException('El traslado no cuadra: la suma de MONTO no es cero.');
            }

            foreach ($lineas as $linea) {
                $conexion->table('REGISTRO')->insert($linea);
            }

            // Los triggers RECALCULO_R_INSERTAR ya actualizaron el stock de los dos productos.
            $stock = fn (int $noreg) => LineasTraslado::decimal($conexion->table('CUENTAS')->where('NOREG', $noreg)->value('CANTIDAD'));

            return [
                'dual' => $noregs[0],
                'noregs' => $noregs,
                'stock_origen' => $stock($noregOrigen),
                'stock_destino' => $stock($noregDestino),
            ];
        });
    }

    private function siguienteNoreg(ConnectionInterface $conexion, string $generador): int
    {
        if (! preg_match('/^[A-Z0-9_$]+$/', $generador)) {
            throw new InvalidArgumentException('Nombre de generador inválido.');
        }

        return (int) $conexion->selectOne("SELECT GEN_ID($generador, 1) AS ID FROM RDB\$DATABASE")->ID;
    }
}
