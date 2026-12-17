<?php

namespace App\Services\Almacen;

use App\Enums\MotivoMovimiento;
use Carbon\CarbonInterface;

/**
 * Arma las líneas de REGISTRO de una salida o entrada de productos, idénticas al sistema anterior.
 *
 * salidas.xlsx (Merma de 4 unidades, PC 1.2):
 *   NOREG 642953  ULINK 593109         CANTIDAD +4  MONTO +4.8
 *     "Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;"
 *   NOREG 642954  ULINK 2080100000005  CANTIDAD -4  MONTO -4.8
 *     "Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059"  (cortado a 64)
 *   DUAL 642952 en ambas: un número del generador tomado ANTES de las líneas.
 *
 * Con varios productos el sistema anterior graba primero todas las contrapartidas y después
 * todas las líneas de producto (asiento DUAL 44942). Las líneas de un DUAL suman MONTO = 0.
 * Clase pura (sin base de datos) para poder probarla de forma unitaria.
 */
class LineasEntradaSalida
{
    /** Largo con el que el sistema anterior corta el DETALLE de la línea "Stock …". */
    public const LARGO_DETALLE_STOCK = 64;

    /**
     * @param  array{glosa?: ?string, tipo_doc?: ?string, documento?: ?string, turno: int, fecha: CarbonInterface, usuario: string, cuenta: string}  $cabecera
     * @param  list<array{0: array{LINK: string, PRODUCTO: ?string, UNIDAD: ?string, PC: mixed}, 1: string}>  $productos  [fila de CUENTAS, cantidad]
     * @param  list<int>  $noregs  2 por producto, en el orden en que se graban
     * @return list<array<string, mixed>>
     */
    public static function construir(MotivoMovimiento $motivo, array $cabecera, array $productos, int $dual, array $noregs): array
    {
        if (count($noregs) !== 2 * count($productos)) {
            throw new \InvalidArgumentException('Se necesitan dos NOREG por producto.');
        }

        $contrapartidas = [];
        $lineasProducto = [];

        foreach (array_values($productos) as $i => [$producto, $cantidad]) {
            $cantidad = LineasMovimiento::decimal($cantidad);
            $costo = LineasMovimiento::decimal((string) ($producto['PC'] ?? '0'));
            $monto = bcmul($cantidad, $costo, 6);
            $unidad = trim((string) ($producto['UNIDAD'] ?? ''));
            $codigo = trim((string) ($producto['PRODUCTO'] ?? '')) ?: $producto['LINK'];

            // La contrapartida lleva el signo opuesto al stock: una salida la suma, una entrada la resta.
            $signo = $motivo->esSalida() ? '1' : '-1';
            $detalle = self::detalle($motivo, $cabecera, LineasMovimiento::texto($cantidad), $unidad, $codigo);
            // El sistema anterior escribe la cantidad de "Stock Sobrantes" con signo y dos decimales: "-3.00".
            $cantidadStock = $motivo->esSalida() ? LineasMovimiento::texto($cantidad) : number_format(-(float) $cantidad, 2, '.', '');
            $detalleStock = 'Stock '.self::detalle($motivo, $cabecera, $cantidadStock, $unidad, $codigo);

            $comunes = [
                'FECHA' => $cabecera['fecha']->toDateString(),
                'UNIDAD' => self::corto($unidad === '' ? null : $unidad, 18),
                'PRODUCTO' => self::corto($producto['PRODUCTO'] ?? null, 18),
                'PC' => $costo,
                'PV' => $costo,
                'PU' => null,
                'SUBTOTAL' => null,
                'IGV' => null,
                'NUMOP' => null,
                'ESPRODUCTO' => null,
                'TIPOOPERACION' => null,
                'CALCULO' => 0,
                'CANCELADO' => 0,
                'TURNO' => $cabecera['turno'],
                'TIPO_SESION' => 3,
                'NICK' => self::corto($cabecera['usuario'], 32),
                'CODIGO_VENDEDOR' => self::corto($cabecera['usuario'], 36),
                'DUAL' => $dual,
            ];

            $contrapartidas[] = ['NOREG' => $noregs[$i]] + $comunes + [
                'ULINK' => $cabecera['cuenta'],
                'DETALLE' => self::corto($detalle, 250),
                'CANTIDAD' => bcmul($cantidad, $signo, 6),
                'MONTO' => bcmul($monto, $signo, 6),
            ];

            $lineasProducto[] = ['NOREG' => $noregs[count($productos) + $i]] + $comunes + [
                'ULINK' => $producto['LINK'],
                'DETALLE' => self::corto($detalleStock, self::LARGO_DETALLE_STOCK),
                'CANTIDAD' => bcmul($cantidad, bcmul($signo, '-1'), 6),
                'MONTO' => bcmul($monto, bcmul($signo, '-1'), 6),
            ];
        }

        return [...$contrapartidas, ...$lineasProducto];
    }

    /**
     * "{motivo} {glosa}[ {tipo doc} Nº{documento};] {cantidad} {unidad} {código};"
     * Sin glosa ni documento queda "Merma  1 NIU 7758574003776;" (doble espacio), igual que el sistema anterior.
     */
    public static function detalle(MotivoMovimiento $motivo, array $cabecera, string $cantidad, string $unidad, string $codigo): string
    {
        $documento = trim((string) ($cabecera['documento'] ?? ''));
        $tipoDoc = trim((string) ($cabecera['tipo_doc'] ?? '')) ?: 'Doc';
        $parteDoc = $documento === '' ? '' : " {$tipoDoc} Nº{$documento};";

        return $motivo->etiqueta().' '.trim((string) ($cabecera['glosa'] ?? '')).$parteDoc
            .' '.$cantidad.' '.trim("{$unidad} {$codigo}").';';
    }

    private static function corto(?string $texto, int $largo): ?string
    {
        return $texto === null ? null : mb_substr($texto, 0, $largo);
    }
}
