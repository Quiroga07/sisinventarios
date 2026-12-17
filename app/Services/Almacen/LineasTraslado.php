<?php

namespace App\Services\Almacen;

use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Arma las tres líneas de REGISTRO de un traslado entre almacenes, iguales a las del sistema anterior
 * (docs/examen/insumos/traslados.xlsx, tabla 3.2 de docs/examen/caso.md).
 *
 * Ejemplo: 2 NIU de "Ajinomen Gallina 50g" (2080100000053) a "Ajinomen Gallina Picante 50g" (2080100000054), PC 3.4:
 *   NOREG 642955  ULINK origen   "TRASLADO A Ajinomen Gallina Picante 50g"   CANTIDAD -2    MONTO -6.8
 *   NOREG 642956  ULINK destino  "TRASLADO DE Ajinomen Gallina 50g"          CANTIDAD +2    MONTO +6.8
 *   NOREG 642957  ULINK destino  "Dif. por traslado de productos ...53 a ...54"  CANTIDAD NULL  MONTO 0
 *
 * DUAL = NOREG de la primera línea. La línea de diferencia lleva lo que falta para que el DUAL sume MONTO = 0
 * (cuando los costos o las cantidades de origen y destino no son iguales).
 * Clase pura (sin base de datos) para poder probarla de forma unitaria.
 */
class LineasTraslado
{
    /** Tipo de sesión de los traslados en el sistema anterior. */
    public const TIPO_SESION = 30;

    public const IGV = '0.18';

    /**
     * @param  array{LINK: string, DETALLE: ?string, UNIDAD: ?string, PC: mixed, PU: mixed}  $origen  fila de CUENTAS
     * @param  array{LINK: string, DETALLE: ?string, UNIDAD: ?string, PC: mixed, PU: mixed}  $destino  fila de CUENTAS
     * @param  array{0: int, 1: int, 2: int}  $noregs  tres valores de GENNROREG, en orden
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>} [origen, destino, diferencia]
     */
    public static function construir(
        array $origen,
        array $destino,
        string $cantidadOrigen,
        string $cantidadDestino,
        array $noregs,
        string $usuario,
        CarbonInterface $fecha,
    ): array {
        if (count($noregs) !== 3) {
            throw new InvalidArgumentException('Un traslado necesita exactamente 3 NOREG.');
        }

        [$noregOrigen, $noregDestino, $noregDiferencia] = array_values($noregs);

        $cantidadOrigen = self::decimal($cantidadOrigen);
        $cantidadDestino = self::decimal($cantidadDestino);

        $montoOrigen = bcmul(bcmul($cantidadOrigen, '-1', 6), self::decimal($origen['PC'] ?? null), 6);
        $montoDestino = bcmul($cantidadDestino, self::decimal($destino['PC'] ?? null), 6);
        $montoDiferencia = bcmul(bcadd($montoOrigen, $montoDestino, 6), '-1', 6);

        $linkOrigen = trim((string) $origen['LINK']);
        $linkDestino = trim((string) $destino['LINK']);

        // Columnas iguales en las tres líneas. FECHADETALLE y UNIDADPRODUCTO son COMPUTED BY: no se envían.
        $comunes = [
            'DUAL' => $noregOrigen,
            'FECHA' => $fecha->toDateString(),
            'PRODUCTO' => null,
            'CALCULO' => null,
            'CANCELADO' => 0,
            'RESTO' => 0,
            'TURNO' => 0,
            'TIPO_SESION' => self::TIPO_SESION,
            'NICK' => self::corto($usuario, 32),
            'CODIGO_VENDEDOR' => null,
            'ITEM' => 0,
            'TIPOOPERACION' => null,
            'ESPRODUCTO' => 1,
        ];

        $lineaOrigen = ['NOREG' => $noregOrigen] + $comunes + self::precios($origen) + [
            'ULINK' => $linkOrigen,
            'DETALLE' => self::corto('TRASLADO A '.self::texto($destino['DETALLE'] ?? null), 250),
            'UNIDAD' => self::unidad($origen),
            'CANTIDAD' => bcmul($cantidadOrigen, '-1', 6),
            'MONTO' => $montoOrigen,
            'SUBTOTAL' => $montoOrigen,
            'IGV' => self::IGV,
        ];

        $lineaDestino = ['NOREG' => $noregDestino] + $comunes + self::precios($destino) + [
            'ULINK' => $linkDestino,
            'DETALLE' => self::corto('TRASLADO DE '.self::texto($origen['DETALLE'] ?? null), 250),
            'UNIDAD' => self::unidad($destino),
            'CANTIDAD' => $cantidadDestino,
            'MONTO' => $montoDestino,
            'SUBTOTAL' => $montoDestino,
            'IGV' => self::IGV,
        ];

        $lineaDiferencia = ['NOREG' => $noregDiferencia] + $comunes + self::precios($destino) + [
            'ULINK' => $linkDestino,
            'DETALLE' => self::corto("Dif. por traslado de productos {$linkOrigen} a {$linkDestino}", 250),
            'UNIDAD' => null,
            'CANTIDAD' => null,
            'MONTO' => $montoDiferencia,
            'SUBTOTAL' => $montoDiferencia,
            'IGV' => null,
        ];

        return [$lineaOrigen, $lineaDestino, $lineaDiferencia];
    }

    /** Suma de MONTO de las líneas (debe ser 0 para que el DUAL cuadre). */
    public static function suma(array $lineas): string
    {
        return array_reduce($lineas, fn (string $total, array $linea) => bcadd($total, self::decimal($linea['MONTO'] ?? null), 6), '0.000000');
    }

    /** Normaliza a texto decimal con 6 decimales (NUMERIC(16,6)); lo que no es número vale 0. */
    public static function decimal(mixed $valor): string
    {
        $valor = trim((string) $valor);

        if (! preg_match('/^-?\d+(\.\d+)?$/', $valor)) {
            $valor = '0';
        }

        return bcadd($valor, '0', 6);
    }

    /** Cantidad sin ceros sobrantes: 2, 2.5. */
    public static function cantidadTexto(mixed $valor): string
    {
        $texto = rtrim(rtrim(self::decimal($valor), '0'), '.');

        return $texto === '' || $texto === '-' || $texto === '-0' ? '0' : $texto;
    }

    /**
     * Precios que el sistema anterior copia del producto: PC = PV = CUENTAS.PC (costo); PU = PU_OR = CUENTAS.PU.
     * En STOREF, CUENTAS.PV no es el precio de venta (Ajinomen Gallina 50g: PC 3.4, PV 3.4, PU 4.5).
     *
     * @return array{PC: string, PV: string, PU: string, PU_OR: string}
     */
    private static function precios(array $producto): array
    {
        $costo = self::decimal($producto['PC'] ?? null);
        $venta = self::decimal($producto['PU'] ?? $producto['PV'] ?? null);

        return ['PC' => $costo, 'PV' => $costo, 'PU' => $venta, 'PU_OR' => $venta];
    }

    private static function unidad(array $producto): ?string
    {
        $unidad = self::texto($producto['UNIDAD'] ?? null);

        return $unidad === '' ? null : self::corto($unidad, 18);
    }

    private static function texto(mixed $valor): string
    {
        return trim((string) $valor);
    }

    private static function corto(?string $texto, int $largo): ?string
    {
        return $texto === null ? null : mb_substr($texto, 0, $largo);
    }
}
