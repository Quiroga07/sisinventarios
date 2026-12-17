<?php

namespace Tests\Feature;

use App\Services\Almacen\RegistrarMovimiento;
use Tests\TestCase;

/**
 * Validación del formulario de salidas y entradas. El servicio se simula para garantizar
 * que ninguna de estas peticiones llegue a grabar.
 */
class AlmacenValidacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(RegistrarMovimiento::class)->shouldNotReceive('ejecutar');
    }

    private function enviar(array $datos)
    {
        return $this->post('/almacen', $datos + [
            'clase' => 'salida',
            'tipo_mov' => 'merma',
            'glosa' => 'POR CONTEO EN PRODUCTOS',
            'tipo_doc' => 'Doc',
            'documento' => '123456',
            'turno' => 0,
            'fecha' => now()->toDateString(),
            'items' => [['producto' => 1324, 'cantidad' => 1]],
        ]);
    }

    public function test_el_formulario_se_muestra_como_el_del_sistema_anterior(): void
    {
        $this->get('/almacen/nuevo')
            ->assertOk()
            ->assertSee('Salida y entrada de productos')
            ->assertSee(['Nº Doc', 'Fecha', 'Turno', 'Detalle Mov.', 'Mañana', 'Merma', 'Sobrantes'])
            ->assertSee(['Código', 'Movimiento', 'Sub_Total', 'Total en Documento'])
            ->assertSee(['Borrar todo', 'Registrar', 'Cancelar'])
            ->assertSee('data-buscador-abrir="salida"', false)
            ->assertDontSee('Usuario responsable');
    }

    public function test_requiere_productos(): void
    {
        $this->enviar(['items' => []])->assertSessionHasErrors(['items' => 'Agrega al menos un producto.']);
    }

    public function test_rechaza_clase_y_motivo_desconocidos(): void
    {
        $this->enviar(['clase' => 'compra'])->assertSessionHasErrors('clase');
        $this->enviar(['tipo_mov' => 'regalo'])->assertSessionHasErrors('tipo_mov');
    }

    public function test_el_motivo_debe_ser_de_la_clase_elegida(): void
    {
        $this->enviar(['clase' => 'entrada', 'tipo_mov' => 'merma'])->assertSessionHasErrors('tipo_mov');
        $this->enviar(['clase' => 'salida', 'tipo_mov' => 'sobrantes'])->assertSessionHasErrors('tipo_mov');
    }

    public function test_valida_turno_y_fecha(): void
    {
        $this->enviar(['turno' => 9])->assertSessionHasErrors('turno');
        $this->enviar(['fecha' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['fecha' => 'La fecha no puede ser posterior a hoy.']);
        $this->enviar(['fecha' => '16/12/2026'])->assertSessionHasErrors('fecha');
    }

    public function test_valida_documento_y_glosa(): void
    {
        $this->enviar(['documento' => "1'; DROP"])->assertSessionHasErrors('documento');
        $this->enviar(['tipo_doc' => 'FACTURA'])->assertSessionHasErrors('tipo_doc');
        $this->enviar(['glosa' => str_repeat('A', 101)])->assertSessionHasErrors('glosa');
    }

    public function test_rechaza_cantidades_invalidas(): void
    {
        $this->enviar(['items' => [['producto' => 1324, 'cantidad' => 0]]])->assertSessionHasErrors('items.0.cantidad');
        $this->enviar(['items' => [['producto' => 1324, 'cantidad' => -3]]])->assertSessionHasErrors('items.0.cantidad');
        $this->enviar(['items' => [['producto' => 1324, 'cantidad' => '1.23456']]])->assertSessionHasErrors('items.0.cantidad');
        $this->enviar(['items' => [['producto' => 1324, 'cantidad' => 'abc']]])->assertSessionHasErrors('items.0.cantidad');
    }

    public function test_rechaza_producto_invalido(): void
    {
        $this->enviar(['items' => [['producto' => 'x', 'cantidad' => 1]]])
            ->assertSessionHasErrors(['items.0.producto' => 'El producto seleccionado no es válido.']);
    }

    public function test_limita_la_cantidad_de_productos(): void
    {
        $items = array_fill(0, config('inventario.max_productos') + 1, ['producto' => 1324, 'cantidad' => 1]);

        $this->enviar(['items' => $items])->assertSessionHasErrors('items');
    }

    public function test_la_busqueda_requiere_texto(): void
    {
        $this->getJson('/almacen/productos')->assertUnprocessable();
    }
}
