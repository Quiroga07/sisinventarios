<?php

namespace Tests\Unit;

use App\Services\Almacen\LineasTraslado;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * El traslado debe generar en REGISTRO las mismas tres líneas que el sistema anterior.
 * Los valores esperados están copiados de docs/examen/insumos/traslados.xlsx
 * ("select * from registro where dual = 642955").
 */
class LineasTrasladoTest extends TestCase
{
    private const ORIGEN = [
        'LINK' => '2080100000053', 'DETALLE' => 'Ajinomen Gallina 50g', 'UNIDAD' => 'NIU', 'PC' => '3.400000', 'PV' => '3.400000', 'PU' => '4.500000',
    ];

    private const DESTINO = [
        'LINK' => '2080100000054', 'DETALLE' => 'Ajinomen Gallina Picante 50g', 'UNIDAD' => 'NIU', 'PC' => '3.400000', 'PV' => '3.400000', 'PU' => '4.500000',
    ];

    /** Columnas de traslados.xlsx que graba el sistema (sin las COMPUTED BY ni las que quedan en NULL por defecto). */
    private const EXCEL = [
        [
            'NOREG' => 642955, 'DUAL' => 642955, 'FECHA' => '2026-12-16',
            'DETALLE' => 'TRASLADO A Ajinomen Gallina Picante 50g', 'UNIDAD' => 'NIU', 'ULINK' => '2080100000053',
            'CANTIDAD' => -2, 'PC' => 3.4, 'PV' => 3.4, 'PU' => 4.5, 'PU_OR' => 4.5, 'MONTO' => -6.8, 'SUBTOTAL' => -6.8, 'IGV' => 0.18,
            'PRODUCTO' => null, 'CALCULO' => null, 'CODIGO_VENDEDOR' => null, 'TIPOOPERACION' => null,
            'CANCELADO' => 0, 'RESTO' => 0, 'TURNO' => 0, 'TIPO_SESION' => 30, 'NICK' => 'SYSDBA', 'ITEM' => 0, 'ESPRODUCTO' => 1,
        ],
        [
            'NOREG' => 642956, 'DUAL' => 642955, 'FECHA' => '2026-12-16',
            'DETALLE' => 'TRASLADO DE Ajinomen Gallina 50g', 'UNIDAD' => 'NIU', 'ULINK' => '2080100000054',
            'CANTIDAD' => 2, 'PC' => 3.4, 'PV' => 3.4, 'PU' => 4.5, 'PU_OR' => 4.5, 'MONTO' => 6.8, 'SUBTOTAL' => 6.8, 'IGV' => 0.18,
            'PRODUCTO' => null, 'CALCULO' => null, 'CODIGO_VENDEDOR' => null, 'TIPOOPERACION' => null,
            'CANCELADO' => 0, 'RESTO' => 0, 'TURNO' => 0, 'TIPO_SESION' => 30, 'NICK' => 'SYSDBA', 'ITEM' => 0, 'ESPRODUCTO' => 1,
        ],
        [
            'NOREG' => 642957, 'DUAL' => 642955, 'FECHA' => '2026-12-16',
            'DETALLE' => 'Dif. por traslado de productos 2080100000053 a 2080100000054', 'UNIDAD' => null, 'ULINK' => '2080100000054',
            'CANTIDAD' => null, 'PC' => 3.4, 'PV' => 3.4, 'PU' => 4.5, 'PU_OR' => 4.5, 'MONTO' => 0, 'SUBTOTAL' => 0, 'IGV' => null,
            'PRODUCTO' => null, 'CALCULO' => null, 'CODIGO_VENDEDOR' => null, 'TIPOOPERACION' => null,
            'CANCELADO' => 0, 'RESTO' => 0, 'TURNO' => 0, 'TIPO_SESION' => 30, 'NICK' => 'SYSDBA', 'ITEM' => 0, 'ESPRODUCTO' => 1,
        ],
    ];

    public function test_genera_las_tres_lineas_iguales_al_excel_del_sistema_anterior(): void
    {
        $lineas = LineasTraslado::construir(
            self::ORIGEN, self::DESTINO, '2', '2', [642955, 642956, 642957], 'SYSDBA', Carbon::parse('2026-12-16'),
        );

        $this->assertCount(3, $lineas);

        foreach (self::EXCEL as $i => $esperada) {
            // Mismas columnas que el Excel, ni una más ni una menos.
            $this->assertEqualsCanonicalizing(array_keys($esperada), array_keys($lineas[$i]), "Columnas de la línea {$i}");

            foreach ($esperada as $columna => $valor) {
                $this->assertMismoValor($valor, $lineas[$i][$columna], "Línea {$i}, columna {$columna}");
            }
        }
    }

    public function test_las_lineas_del_dual_suman_cero(): void
    {
        $lineas = LineasTraslado::construir(self::ORIGEN, self::DESTINO, '2', '2', [1, 2, 3], 'SYSDBA', Carbon::today());

        $this->assertSame('0.000000', LineasTraslado::suma($lineas));
    }

    public function test_la_diferencia_cuadra_cuando_cambian_cantidad_y_costo(): void
    {
        // 1 caja (PC 40) se traslada como 12 unidades (PC 3.4): 12 × 3.4 = 40.8, falta -0.8 para cuadrar.
        $caja = ['LINK' => '2080100000060', 'DETALLE' => 'Ajinomen caja x12', 'UNIDAD' => 'CAJ', 'PC' => '40', 'PV' => '40', 'PU' => '50'];

        [$origen, $destino, $diferencia] = LineasTraslado::construir($caja, self::DESTINO, '1', '12', [10, 11, 12], 'ALMACEN1', Carbon::today());

        $this->assertSame('-1.000000', $origen['CANTIDAD']);
        $this->assertSame('-40.000000', $origen['MONTO']);
        $this->assertSame('CAJ', $origen['UNIDAD']);
        $this->assertSame('40.000000', $origen['PC']);
        $this->assertSame('50.000000', $origen['PU']);

        $this->assertSame('12.000000', $destino['CANTIDAD']);
        $this->assertSame('40.800000', $destino['MONTO']);

        $this->assertSame('-0.800000', $diferencia['MONTO']);
        $this->assertSame($diferencia['MONTO'], $diferencia['SUBTOTAL']);
        $this->assertSame('2080100000054', $diferencia['ULINK']);
        $this->assertSame('Dif. por traslado de productos 2080100000060 a 2080100000054', $diferencia['DETALLE']);
        $this->assertSame('0.000000', LineasTraslado::suma([$origen, $destino, $diferencia]));
    }

    public function test_dual_es_el_primer_noreg_y_nick_es_el_usuario(): void
    {
        $lineas = LineasTraslado::construir(self::ORIGEN, self::DESTINO, '1.5', '1.5', [700, 701, 702], 'ALMACEN1', Carbon::today());

        $this->assertSame([700, 701, 702], array_column($lineas, 'NOREG'));
        $this->assertSame([700, 700, 700], array_column($lineas, 'DUAL'));
        $this->assertSame(['ALMACEN1', 'ALMACEN1', 'ALMACEN1'], array_column($lineas, 'NICK'));
        $this->assertSame('-5.100000', $lineas[0]['MONTO']);
    }

    public function test_no_envia_columnas_computed_by(): void
    {
        foreach (LineasTraslado::construir(self::ORIGEN, self::DESTINO, '2', '2', [1, 2, 3], 'SYSDBA', Carbon::today()) as $linea) {
            // Firebird responde "attempted update of read-only column" si se envían.
            $this->assertArrayNotHasKey('FECHADETALLE', $linea);
            $this->assertArrayNotHasKey('UNIDADPRODUCTO', $linea);
        }
    }

    public function test_exige_tres_noreg(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        LineasTraslado::construir(self::ORIGEN, self::DESTINO, '2', '2', [1, 2], 'SYSDBA', Carbon::today());
    }

    /** Compara números con 6 decimales (como NUMERIC de Firebird) y el resto de forma exacta. */
    private function assertMismoValor(mixed $esperado, mixed $real, string $mensaje): void
    {
        if (is_int($esperado) || is_float($esperado)) {
            if (is_int($real)) {
                $this->assertSame($esperado, $real, $mensaje);

                return;
            }

            $this->assertIsString($real, $mensaje);
            $this->assertSame(0, bccomp((string) $esperado, $real, 6), "{$mensaje}: se esperaba {$esperado} y llegó {$real}");

            return;
        }

        $this->assertSame($esperado, $real, $mensaje);
    }
}
