<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Requerimiento a: ADMIN entra a todo; ALMACEN solo a ajuste de stock, traslados, entradas/salidas y buscador.
 * Sin consultar la base: se usan pantallas que no leen datos y rutas de prueba.
 */
class RolesTest extends TestCase
{
    protected bool $autenticar = false;

    protected function setUp(): void
    {
        parent::setUp();

        // Rutas de prueba con el mismo middleware que routes/web.php.
        Route::middleware(['web', 'auth', 'rol:ADMIN'])->get('/_prueba/solo-admin', fn () => 'admin ok');
        Route::middleware(['web', 'auth', 'rol:ADMIN,ALMACEN'])->get('/_prueba/almacen', fn () => 'almacen ok');
    }

    public function test_almacen_no_entra_a_lo_que_es_solo_de_admin(): void
    {
        $this->actingAs($this->usuarioDePrueba('ALMACEN'));

        foreach (['/cuentas', '/registros', '/_prueba/solo-admin'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->getJson('/estado')->assertForbidden()->assertJsonFragment(['message' => 'Tu rol (ALMACEN) no tiene permiso para entrar a esta opción.']);
    }

    public function test_almacen_entra_a_sus_opciones(): void
    {
        $this->actingAs($this->usuarioDePrueba('ALMACEN'));

        $this->get('/ajuste-stock')->assertOk();
        $this->get('/almacen/nuevo')->assertOk();
        $this->get('/traslados/nuevo')->assertOk();
        $this->getJson('/productos/buscar?q=')->assertOk();
        $this->get('/_prueba/almacen')->assertOk()->assertSee('almacen ok');
    }

    public function test_almacen_en_la_portada_va_a_ajuste_de_stock(): void
    {
        $this->actingAs($this->usuarioDePrueba('ALMACEN'));

        $this->get('/')->assertRedirect(route('ajuste.index'));
    }

    public function test_admin_entra_a_todo(): void
    {
        $this->actingAs($this->usuarioDePrueba('ADMIN'));

        $this->get('/_prueba/solo-admin')->assertOk()->assertSee('admin ok');
        $this->get('/_prueba/almacen')->assertOk();
        $this->get('/ajuste-stock')->assertOk();
        $this->get('/almacen/nuevo')->assertOk();
        $this->get('/traslados/nuevo')->assertOk();
        $this->getJson('/productos/buscar?q=')->assertOk();
    }

    public function test_una_categoria_sin_rol_web_no_entra_a_nada(): void
    {
        $this->actingAs($this->usuarioDePrueba('VENDEDOR'));

        $this->get('/ajuste-stock')->assertForbidden();
        $this->get('/almacen/nuevo')->assertForbidden();
        $this->get('/traslados/nuevo')->assertForbidden();
        $this->getJson('/almacenes')->assertForbidden();
        $this->getJson('/productos/buscar?q=')->assertForbidden();
        $this->get('/_prueba/almacen')->assertForbidden();
        $this->get('/')->assertForbidden();
    }

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get('/_prueba/solo-admin')->assertRedirect('/login');
        $this->get('/ajuste-stock')->assertRedirect('/login');
        $this->get('/almacen/nuevo')->assertRedirect('/login');
        $this->get('/traslados/nuevo')->assertRedirect('/login');
        $this->get('/cuentas')->assertRedirect('/login');
        $this->get('/registros')->assertRedirect('/login');
    }
}
