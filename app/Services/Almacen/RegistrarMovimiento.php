<?php

namespace App\Services\Almacen;

use App\Enums\MotivoMovimiento;
use App\Models\Cuenta;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Validation\ValidationException;

/**
 * Graba una salida o entrada de productos en REGISTRO, compatible con el sistema anterior.
 *
 * Todo ocurre en una transacción: si un producto falla, no se graba nada.
 * Solo hace INSERT; los triggers RECALCULO_R_* actualizan el stock y el saldo en CUENTAS.
 */
class RegistrarMovimiento
{
    public function __construct(private readonly ConnectionResolverInterface $db) {}

    /**
     * @param  array{glosa?: ?string, tipo_doc?: ?string, documento?: ?string, turno: int, fecha: \Carbon\CarbonInterface}  $cabecera
     * @param  array<int, array{producto: int|string, cantidad: string|int|float}>  $items  producto = CUENTAS.NOREG
     * @return int DUAL de la operación (agrupa todas sus líneas)
     *
     * @throws ValidationException si un producto no existe, no es producto o no tiene stock suficiente
     */
    public function ejecutar(MotivoMovimiento $motivo, array $cabecera, array $items, string $usuario): int
    {
        $config = config('inventario');
        $cabecera['usuario'] = mb_strtoupper(trim($usuario));
        $items = $this->agrupar($items);

        $conexion = $this->db->connection('firebird');

        return $conexion->transaction(function () use ($conexion, $motivo, $cabecera, $items, $config) {
            $cabecera['cuenta'] = $this->cuentaContrapartida($conexion, $motivo);
            $permitirNegativo = $config['permitir_stock_negativo'] || $this->baseDePermiteStockNegativo($conexion);

            // Igual que el sistema anterior: el DUAL es un número del generador tomado antes de las líneas.
            $dual = $this->siguienteNumero($conexion, $config['generador']);

            $productos = [];
            foreach ($items as $indice => [$noreg, $cantidad]) {
                $producto = $this->bloquearProducto($conexion, $noreg, $indice);

                if ($motivo->esSalida() && ! $permitirNegativo
                    && bccomp($cantidad, LineasMovimiento::decimal((string) $producto['CANTIDAD']), 6) > 0) {
                    throw ValidationException::withMessages([
                        "items.$indice.cantidad" => sprintf(
                            'Stock insuficiente de %s: hay %s y se quiere retirar %s.',
                            trim((string) $producto['DETALLE']),
                            LineasMovimiento::texto((string) $producto['CANTIDAD']),
                            LineasMovimiento::texto($cantidad),
                        ),
                    ]);
                }

                $productos[] = [$producto, $cantidad];
            }

            $noregs = [];
            for ($i = 0; $i < 2 * count($productos); $i++) {
                $noregs[] = $this->siguienteNumero($conexion, $config['generador']);
            }

            foreach (LineasEntradaSalida::construir($motivo, $cabecera, $productos, $dual, $noregs) as $linea) {
                $conexion->table('REGISTRO')->insert($linea);
            }

            return $dual;
        });
    }

    /**
     * El sistema anterior deja el stock en negativo si CONFIGURACION lo permite
     * (SISTEMA / PERMITIR_STOCK_NEGATIVO = SI): salidas.xlsx retira 4 unidades de un producto sin stock.
     */
    public function baseDePermiteStockNegativo(ConnectionInterface $conexion): bool
    {
        $valor = $conexion->table('CONFIGURACION')
            ->where('CATEGORIA', 'SISTEMA')
            ->where('PARAMETRO', 'PERMITIR_STOCK_NEGATIVO')
            ->value('VALOR');

        return mb_strtoupper(trim((string) $valor)) === 'SI';
    }

    /**
     * Cuenta contrapartida configurada en el sistema anterior (CONFIGURACION), o la de por defecto.
     */
    public function cuentaContrapartida(ConnectionInterface $conexion, MotivoMovimiento $motivo): string
    {
        $configurada = $conexion->table('CONFIGURACION')
            ->where('CATEGORIA', 'CUENTAS')
            ->where('PARAMETRO', $motivo->parametro())
            ->value('VALOR');

        $link = trim((string) $configurada) ?: $motivo->cuentaPorDefecto();

        if ($conexion->table('CUENTAS')->where('LINK', $link)->value('NOREG') === null) {
            throw new \RuntimeException("No existe la cuenta contrapartida $link ({$motivo->parametro()}) en CUENTAS.");
        }

        return $link;
    }

    /**
     * Suma las cantidades de un mismo producto repetido y normaliza a decimal.
     *
     * @return array<int, array{0: int, 1: string}> indexado como el formulario, para ubicar los errores
     */
    private function agrupar(array $items): array
    {
        $agrupados = [];
        $indicePorProducto = [];

        foreach ($items as $indice => $item) {
            $noreg = (int) $item['producto'];
            $cantidad = LineasMovimiento::decimal((string) $item['cantidad']);

            if (isset($indicePorProducto[$noreg])) {
                $primero = $indicePorProducto[$noreg];
                $agrupados[$primero][1] = bcadd($agrupados[$primero][1], $cantidad, 6);
            } else {
                $indicePorProducto[$noreg] = $indice;
                $agrupados[$indice] = [$noreg, $cantidad];
            }
        }

        return $agrupados;
    }

    /** Lee y bloquea la fila del producto hasta el fin de la transacción. */
    private function bloquearProducto(ConnectionInterface $conexion, int $noreg, int $indice): array
    {
        $fila = $conexion->selectOne(
            'SELECT NOREG, LINK, DETALLE, PRODUCTO, UNIDAD, PC, CANTIDAD, ESPRODUCTO FROM CUENTAS WHERE NOREG = ? WITH LOCK',
            [$noreg]
        );

        if (! $fila || (int) $fila->ESPRODUCTO !== Cuenta::TIPO_PRODUCTO) {
            throw ValidationException::withMessages([
                "items.$indice.producto" => 'El producto seleccionado no existe o no es un producto.',
            ]);
        }

        return (array) $fila;
    }

    private function siguienteNumero(ConnectionInterface $conexion, string $generador): int
    {
        if (! preg_match('/^[A-Z0-9_$]+$/', $generador)) {
            throw new \InvalidArgumentException('Nombre de generador inválido.');
        }

        return (int) $conexion->selectOne("SELECT GEN_ID($generador, 1) AS ID FROM RDB\$DATABASE")->ID;
    }
}
