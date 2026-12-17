<?php

namespace Tests\Feature;

use App\Services\Almacen\RegistrarTraslado;
use Illuminate\Support\Carbon;
use Mockery;
use Tests\TestCase;

/**
 * Validación HTTP del módulo de traslados. El servicio se simula: nada se graba.
 */
class TrasladoValidacionTest extends TestCase
{
    public function test_la_pantalla_se_muestra_con_el_buscador_compartido(): void
    {
        $this->get('/traslados/nuevo')
            ->assertOk()
            ->assertSee('Traslado entre almacenes')
            ->assertSee('Trasladar')
            ->assertSee('buscador-modal-origen', false)
            ->assertSee('buscador-modal-destino', false)
            ->assertSee('csrf-token', false);
    }

    public function test_requiere_sesion(): void
    {
        $this->app['auth']->logout();

        $this->get('/traslados/nuevo')->assertRedirect('/login');
        $this->postJson('/traslados', [])->assertUnauthorized();
    }

    public function test_valida_campos_requeridos_y_reglas(): void
    {
        $this->mock(RegistrarTraslado::class)->shouldNotReceive('ejecutar');

        $this->postJson('/traslados', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['origen', 'destino', 'cantidad_origen', 'cantidad_destino', 'fecha']);

        $this->postJson('/traslados', [
            'origen' => 10,
            'destino' => 10,
            'cantidad_origen' => 2,
            'cantidad_destino' => 2,
            'fecha' => '2026-12-17',
        ])->assertUnprocessable()->assertJsonValidationErrors('destino');

        $this->postJson('/traslados', [
            'origen' => 10,
            'destino' => 20,
            'cantidad_origen' => 0,
            'cantidad_destino' => '1.12345',
            'fecha' => '17/12/2026',
        ])->assertUnprocessable()->assertJsonValidationErrors(['cantidad_origen', 'cantidad_destino', 'fecha']);
    }

    public function test_registra_con_el_usuario_de_la_sesion(): void
    {
        $this->mock(RegistrarTraslado::class)
            ->shouldReceive('ejecutar')
            ->once()
            ->with(
                10,
                20,
                '2',
                '2',
                'PRUEBAS',
                Mockery::on(fn ($fecha) => $fecha instanceof Carbon && $fecha->toDateString() === '2026-12-16'),
            )
            ->andReturn([
                'dual' => 950,
                'noregs' => [950, 951, 952],
                'stock_origen' => '8.000000',
                'stock_destino' => '12.000000',
            ]);

        $this->postJson('/traslados', [
            'origen' => 10,
            'destino' => 20,
            'cantidad_origen' => '2',
            'cantidad_destino' => '2',
            'fecha' => '2026-12-16',
        ])
            ->assertCreated()
            ->assertJsonPath('dual', 950)
            ->assertJsonPath('stock_origen', '8.000000')
            ->assertJsonPath('stock_destino', '12.000000')
            ->assertJsonPath('url', route('registros.show', 950));
    }
}
