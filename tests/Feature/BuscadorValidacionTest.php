<?php

namespace Tests\Feature;

use Tests\TestCase;

class BuscadorValidacionTest extends TestCase
{
    public function test_rutas_del_buscador_exigen_sesion(): void
    {
        $this->app['auth']->logout();

        $this->getJson('/almacenes')->assertUnauthorized();
        $this->getJson('/productos/buscar?q=ajinomen')->assertUnauthorized();
    }

    public function test_consulta_vacia_o_solo_separadores_devuelve_lista_vacia(): void
    {
        $this->getJson('/productos/buscar')->assertOk()->assertExactJson([]);
        $this->getJson('/productos/buscar?q=' . urlencode(' ; ; '))->assertOk()->assertExactJson([]);
    }

    public function test_rechaza_busqueda_demasiado_larga(): void
    {
        $largo = str_repeat('a', 151);

        $this->getJson('/productos/buscar?q=' . $largo)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');
    }

    public function test_partial_buscador_se_renderiza_con_varios_ids(): void
    {
        $html = view('partials.buscador-producto', ['id' => 'origen'])->render()
            . view('partials.buscador-producto', ['id' => 'destino'])->render();

        $this->assertStringContainsString('id="buscador-modal-origen"', $html);
        $this->assertStringContainsString('id="buscador-modal-destino"', $html);
        $this->assertStringContainsString('Busca Producto', $html);
        $this->assertStringContainsString('producto-elegido', $html);
    }
}
