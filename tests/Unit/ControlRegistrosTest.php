<?php

namespace Tests\Unit;

use App\Services\ControlRegistros;
use PHPUnit\Framework\TestCase;

class ControlRegistrosTest extends TestCase
{
    public function test_detecta_cuadre_a_cero_con_tolerancia_decimal(): void
    {
        $this->assertTrue(ControlRegistros::estaCuadrado('0'));
        $this->assertTrue(ControlRegistros::estaCuadrado('-0.000000'));
        $this->assertTrue(ControlRegistros::estaCuadrado('0.000050'));
        $this->assertFalse(ControlRegistros::estaCuadrado('0.010000'));
        $this->assertFalse(ControlRegistros::estaCuadrado('-1.5'));
    }

    public function test_normaliza_fila_de_firebird_y_calcula_estado(): void
    {
        $cuadrado = ControlRegistros::normalizarFila((object) [
            'DUAL' => '642955',
            'PRIMER_NOREG' => '642955',
            'FECHA' => '2026-12-16 ',
            'NICK' => 'SYSDBA   ',
            'TIPO_SESION' => '30',
            'LINEAS' => '3',
            'SUMA_MONTO' => '-0.000000',
        ]);

        $this->assertSame(642955, $cuadrado['dual']);
        $this->assertSame(642955, $cuadrado['primer_noreg']);
        $this->assertSame('2026-12-16', $cuadrado['fecha']);
        $this->assertSame('SYSDBA', $cuadrado['nick']);
        $this->assertSame(30, $cuadrado['tipo_sesion']);
        $this->assertSame(3, $cuadrado['lineas']);
        $this->assertSame('0.000000', $cuadrado['suma_monto']);
        $this->assertTrue($cuadrado['cuadrado']);

        $descuadrado = ControlRegistros::normalizarFila([
            'DUAL' => 100,
            'PRIMER_NOREG' => 100,
            'FECHA' => '2026-12-17',
            'NICK' => 'PRUEBAS',
            'TIPO_SESION' => 3,
            'LINEAS' => 2,
            'SUMA_MONTO' => '4.800000',
        ]);

        $this->assertFalse($descuadrado['cuadrado']);
        $this->assertSame('4.800000', $descuadrado['suma_monto']);
    }

    public function test_resume_asientos_cuadrados_y_descuadrados(): void
    {
        $integro = ControlRegistros::resumir([
            ['cuadrado' => true, 'lineas' => 2],
            ['cuadrado' => true, 'lineas' => 3],
        ]);

        $this->assertSame([
            'total' => 2,
            'cuadrados' => 2,
            'descuadrados' => 0,
            'total_lineas' => 5,
            'integro' => true,
        ], $integro);

        $conDescuadre = ControlRegistros::resumir([
            ['cuadrado' => true, 'lineas' => 2],
            ['cuadrado' => false, 'lineas' => 1],
        ]);

        $this->assertSame([
            'total' => 2,
            'cuadrados' => 1,
            'descuadrados' => 1,
            'total_lineas' => 3,
            'integro' => false,
        ], $conDescuadre);
    }

    public function test_etiqueta_sesion_distingue_traslado(): void
    {
        $this->assertSame('Traslado', ControlRegistros::etiquetaSesion(30));
        $this->assertSame('Almacén', ControlRegistros::etiquetaSesion(3));
        $this->assertSame('', ControlRegistros::etiquetaSesion(null));
    }
}
