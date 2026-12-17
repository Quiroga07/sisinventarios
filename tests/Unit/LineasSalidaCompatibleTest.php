<?php

namespace Tests\Unit;

use App\Enums\MotivoMovimiento;
use App\Services\Almacen\LineasEntradaSalida;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Las líneas que arma la web deben ser idénticas a las del sistema anterior:
 * salidas.xlsx (docs/examen/insumos) y asientos reales de STOREF.
 */
class LineasSalidaCompatibleTest extends TestCase
{
    private function cabecera(array $cambios = []): array
    {
        return $cambios + [
            'glosa' => 'POR CONTEO EN PRODUCTOS',
            'tipo_doc' => 'Doc',
            'documento' => '123456',
            'turno' => 0,
            'fecha' => Carbon::parse('2026-12-16'),
            'usuario' => 'SYSDBA',
            'cuenta' => '593109',
        ];
    }

    private function energy(): array
    {
        return ['LINK' => '2080100000005', 'PRODUCTO' => '7401005914546', 'UNIDAD' => 'NIU', 'PC' => '1.2'];
    }

    public function test_merma_igual_a_salidas_xlsx(): void
    {
        $lineas = LineasEntradaSalida::construir(
            MotivoMovimiento::Merma, $this->cabecera(), [[$this->energy(), '4']], 642952, [642953, 642954],
        );

        $this->assertCount(2, $lineas);
        [$contra, $producto] = $lineas;

        $this->assertSame(642953, $contra['NOREG']);
        $this->assertSame(642954, $producto['NOREG']);
        $this->assertSame(642952, $contra['DUAL']);
        $this->assertSame(642952, $producto['DUAL']);

        $this->assertSame('593109', $contra['ULINK']);
        $this->assertSame('2080100000005', $producto['ULINK']);

        $this->assertSame('Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;', $contra['DETALLE']);
        $this->assertSame('Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059', $producto['DETALLE']);
        $this->assertSame(64, mb_strlen($producto['DETALLE']));

        $this->assertSame('4.000000', $contra['CANTIDAD']);
        $this->assertSame('4.800000', $contra['MONTO']);
        $this->assertSame('-4.000000', $producto['CANTIDAD']);
        $this->assertSame('-4.800000', $producto['MONTO']);

        foreach ($lineas as $linea) {
            $this->assertSame('2026-12-16', $linea['FECHA']);
            $this->assertSame('1.200000', $linea['PC']);
            $this->assertSame('1.200000', $linea['PV']);
            $this->assertSame('NIU', $linea['UNIDAD']);
            $this->assertSame('7401005914546', $linea['PRODUCTO']);
            $this->assertSame(0, $linea['TURNO']);
            $this->assertSame(3, $linea['TIPO_SESION']);
            $this->assertSame('SYSDBA', $linea['NICK']);
            $this->assertSame('SYSDBA', $linea['CODIGO_VENDEDOR']);
            $this->assertSame(0, $linea['CALCULO']);
            $this->assertSame(0, $linea['CANCELADO']);

            foreach (['TIPOOPERACION', 'PU', 'SUBTOTAL', 'IGV', 'NUMOP', 'ESPRODUCTO'] as $nulo) {
                $this->assertArrayHasKey($nulo, $linea);
                $this->assertNull($linea[$nulo], "$nulo debe ir NULL como en salidas.xlsx");
            }
        }
    }

    public function test_merma_sin_glosa_ni_documento_igual_al_asiento_7939(): void
    {
        [$contra, $producto] = LineasEntradaSalida::construir(
            MotivoMovimiento::Merma,
            $this->cabecera(['glosa' => null, 'documento' => null]),
            [[['LINK' => '2080100000566', 'PRODUCTO' => '7758574003776', 'UNIDAD' => 'NIU', 'PC' => '4.79'], '1']],
            7939, [7940, 7941],
        );

        $this->assertSame('Merma  1 NIU 7758574003776;', $contra['DETALLE']);
        $this->assertSame('Stock Merma  1 NIU 7758574003776;', $producto['DETALLE']);
        $this->assertSame('4.790000', $contra['MONTO']);
    }

    public function test_sobrantes_de_dos_productos_igual_al_asiento_44942(): void
    {
        $lineas = LineasEntradaSalida::construir(
            MotivoMovimiento::Sobrantes,
            $this->cabecera(['glosa' => null, 'documento' => null, 'cuenta' => '5932']),
            [
                [['LINK' => '2080100000101', 'PRODUCTO' => '7750182000796', 'UNIDAD' => 'NIU', 'PC' => '7.5'], '3'],
                [['LINK' => '2080100000102', 'PRODUCTO' => '7750182004220', 'UNIDAD' => 'NIU', 'PC' => '6.165'], '1'],
            ],
            44942, [44943, 44944, 44945, 44946],
        );

        // Primero las dos contrapartidas y luego las dos líneas de producto, como el sistema anterior.
        $this->assertSame([44943, 44944, 44945, 44946], array_column($lineas, 'NOREG'));
        $this->assertSame(['5932', '5932', '2080100000101', '2080100000102'], array_column($lineas, 'ULINK'));

        $this->assertSame('Sobrantes  3 NIU 7750182000796;', $lineas[0]['DETALLE']);
        $this->assertSame('Sobrantes  1 NIU 7750182004220;', $lineas[1]['DETALLE']);
        $this->assertSame('Stock Sobrantes  -3.00 NIU 7750182000796;', $lineas[2]['DETALLE']);
        $this->assertSame('Stock Sobrantes  -1.00 NIU 7750182004220;', $lineas[3]['DETALLE']);

        $this->assertSame('-3.000000', $lineas[0]['CANTIDAD']);
        $this->assertSame('-22.500000', $lineas[0]['MONTO']);
        $this->assertSame('3.000000', $lineas[2]['CANTIDAD']);
        $this->assertSame('22.500000', $lineas[2]['MONTO']);
        $this->assertSame('6.165000', $lineas[3]['MONTO']);
    }

    public function test_el_dual_suma_cero(): void
    {
        foreach (MotivoMovimiento::cases() as $motivo) {
            $lineas = LineasEntradaSalida::construir(
                $motivo, $this->cabecera(),
                [[$this->energy(), '2.5'], [['LINK' => '2080100000009', 'PRODUCTO' => null, 'UNIDAD' => null, 'PC' => '3.3333'], '7']],
                1, [2, 3, 4, 5],
            );

            $this->assertSame(0, bccomp(array_reduce($lineas, fn ($s, $l) => bcadd($s, $l['MONTO'], 6), '0'), '0', 6), $motivo->value);
        }
    }

    public function test_producto_sin_codigo_usa_el_link(): void
    {
        [$contra] = LineasEntradaSalida::construir(
            MotivoMovimiento::Salidas, $this->cabecera(['glosa' => 'VENCIDOS', 'documento' => null, 'cuenta' => '5932']),
            [[['LINK' => '2080100000009', 'PRODUCTO' => null, 'UNIDAD' => null, 'PC' => '1'], '2']], 1, [2, 3],
        );

        $this->assertSame('Salidas VENCIDOS 2 2080100000009;', $contra['DETALLE']);
        $this->assertNull($contra['UNIDAD']);
    }

    public function test_pide_dos_noreg_por_producto(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LineasEntradaSalida::construir(MotivoMovimiento::Merma, $this->cabecera(), [[$this->energy(), '1']], 1, [2]);
    }

    public function test_motivos_por_clase_y_cuentas(): void
    {
        $this->assertSame([MotivoMovimiento::Merma, MotivoMovimiento::Salidas], MotivoMovimiento::deClase('salida'));
        $this->assertSame([MotivoMovimiento::Sobrantes], MotivoMovimiento::deClase('entrada'));
        $this->assertSame('CUENTA_MERMAS', MotivoMovimiento::Merma->parametro());
        $this->assertSame('593109', MotivoMovimiento::Merma->cuentaPorDefecto());
    }
}
