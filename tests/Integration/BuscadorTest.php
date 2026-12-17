<?php

namespace Tests\Integration;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

class BuscadorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->usaBaseDePruebas()) {
            $this->markTestSkipped('Requiere base de pruebas.');
        }

        try {
            DB::connection('firebird')->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('Firebird no disponible: ' . $e->getMessage());
        }
    }

    public function test_almacenes_lista_el_almacen_principal(): void
    {
        $respuesta = $this->getJson('/almacenes')->assertOk();

        $almacenes = collect($respuesta->json());

        $this->assertTrue(
            $almacenes->contains(fn (array $a) => $a['link'] === '20801' && str_contains($a['detalle'], 'Market Campo Verde')),
            'Se esperaba el almacén 20801 Market Campo Verde en /almacenes.'
        );
    }

    public function test_buscador_con_punto_y_coma_encuentra_ajinomen_gallina(): void
    {
        $respuesta = $this->getJson('/productos/buscar?q=' . urlencode('ajinomen;gallina') . '&almacen=20801')
            ->assertOk();

        $items = collect($respuesta->json());
        $encontrado = $items->firstWhere('detalle', 'Ajinomen Gallina 50g');

        $this->assertNotNull($encontrado, 'El buscador con ";" debe encontrar "Ajinomen Gallina 50g".');
        $this->assertSame('2080100000053', $encontrado['link']);
        $this->assertSame('7754487002875', $encontrado['producto']);
        $this->assertArrayHasKey('noreg', $encontrado);
        $this->assertArrayHasKey('pu', $encontrado);
        $this->assertArrayHasKey('pc', $encontrado);
        $this->assertArrayHasKey('stock', $encontrado);
        $this->assertArrayHasKey('unidad', $encontrado);

        // Exige AND entre términos: no debe traer productos que no contengan "gallina".
        $this->assertTrue(
            $items->every(fn (array $p) => stripos($p['detalle'], 'ajinomen') !== false && stripos($p['detalle'], 'gallina') !== false)
        );
    }

    public function test_buscador_encuentra_por_codigo_de_barras(): void
    {
        $respuesta = $this->getJson('/productos/buscar?q=7754487002875&almacen=20801')->assertOk();

        $items = collect($respuesta->json());
        $this->assertTrue($items->contains(fn (array $p) => $p['link'] === '2080100000053'));
    }
}
