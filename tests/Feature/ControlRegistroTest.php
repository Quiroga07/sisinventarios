<?php

namespace Tests\Feature;

use App\Services\ControlRegistros;
use Tests\TestCase;

class ControlRegistroTest extends TestCase
{
    public function test_admin_ve_el_control_de_registros(): void
    {
        $this->mock(ControlRegistros::class)
            ->shouldReceive('consultar')
            ->once()
            ->andReturn([
                'asientos' => [[
                    'dual' => 642955,
                    'primer_noreg' => 642955,
                    'fecha' => '2026-12-16',
                    'nick' => 'SYSDBA',
                    'tipo_sesion' => 30,
                    'lineas' => 3,
                    'suma_monto' => '0.000000',
                    'cuadrado' => true,
                ]],
                'resumen' => [
                    'total' => 1,
                    'cuadrados' => 1,
                    'descuadrados' => 0,
                    'total_lineas' => 3,
                    'integro' => true,
                ],
            ]);

        $this->get('/control-registros')
            ->assertOk()
            ->assertSee('Control de registros e integridad de asientos')
            ->assertSee('642955')
            ->assertSee('Traslado')
            ->assertSee('Cuadrado')
            ->assertSee(route('registros.show', 642955), false);
    }

    public function test_solo_admin_puede_entrar_al_control(): void
    {
        $this->mock(ControlRegistros::class)->shouldNotReceive('consultar');

        $this->actingAs($this->usuarioDePrueba('ALMACEN'));
        $this->get('/control-registros')->assertForbidden();

        $this->actingAs($this->usuarioDePrueba('VENDEDOR'));
        $this->get('/control-registros')->assertForbidden();

        $this->app['auth']->logout();
        $this->get('/control-registros')->assertRedirect('/login');
    }

    public function test_valida_rango_de_fechas_y_sesion(): void
    {
        $this->mock(ControlRegistros::class)->shouldNotReceive('consultar');

        $this->get('/control-registros?desde=2026-12-17&hasta=2026-12-10')
            ->assertSessionHasErrors('hasta');

        $this->get('/control-registros?sesion=999')
            ->assertSessionHasErrors('sesion');
    }
}
