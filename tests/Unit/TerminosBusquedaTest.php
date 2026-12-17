<?php

namespace Tests\Unit;

use App\Support\TerminosBusqueda;
use PHPUnit\Framework\TestCase;

class TerminosBusquedaTest extends TestCase
{
    public function test_separa_terminos_por_punto_y_coma_y_limpia_espacios(): void
    {
        $this->assertSame(['ajinomen', 'gallina'], TerminosBusqueda::dividir('ajinomen;gallina'));
        $this->assertSame(['ajinomen', 'Gallina', '50g'], TerminosBusqueda::dividir('  ajinomen ; Gallina ; ; 50g ; '));
    }

    public function test_un_solo_termino_devuelve_un_elemento(): void
    {
        $this->assertSame(['7754487002875'], TerminosBusqueda::dividir('7754487002875'));
    }

    public function test_texto_vacio_o_solo_separadores_devuelve_vacio(): void
    {
        $this->assertSame([], TerminosBusqueda::dividir(null));
        $this->assertSame([], TerminosBusqueda::dividir(''));
        $this->assertSame([], TerminosBusqueda::dividir('   ;  ; '));
    }

    public function test_controla_largo_maximo_para_columna_producto(): void
    {
        $this->assertTrue(TerminosBusqueda::cabeEnProducto('123456789012345678'));
        $this->assertFalse(TerminosBusqueda::cabeEnProducto('1234567890123456789'));
    }
}
