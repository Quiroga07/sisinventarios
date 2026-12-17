<?php

namespace Tests\Integration;

use App\Http\Controllers\Auth\LoginController;
use App\Models\UsuarioLegacy;
use App\Support\CifradoLegacy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use Throwable;

/**
 * Login real contra FBUSERSV4 de la copia STORE_PRUEBAS.FDB (requerimiento a).
 *
 * Cada prueba inserta sus propios usuarios dentro de una transacción y la revierte al terminar,
 * así no depende de conocer las claves reales del cliente ni deja nada grabado.
 */
class LoginTest extends TestCase
{
    protected bool $autenticar = false;

    private const CLAVE = 'Prueba#2026';

    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->usaBaseDePruebas()) {
            $this->markTestSkipped('Las pruebas de login escriben usuarios temporales: solo corren contra una base *PRUEBAS*.');
        }

        try {
            DB::connection('firebird')->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('Copia de pruebas no disponible: '.$e->getMessage());
        }

        DB::connection('firebird')->beginTransaction();

        foreach (['T.ADMIN' => 'ADMIN', 'T.ALMACEN' => 'ALMACEN', 'T.VENDEDOR' => 'VENDEDOR'] as $nick => $categoria) {
            DB::connection('firebird')->table('FBUSERSV4')->insert([
                'NICK' => $nick,
                'CATEGORIA' => $categoria,
                'CLAVE' => CifradoLegacy::encriptar(self::CLAVE),
                'NOMBRE' => 'Prueba',
                'TURNO' => 0,
            ]);
            RateLimiter::clear($nick.'|127.0.0.1');
        }
    }

    protected function tearDown(): void
    {
        if ($this->usaBaseDePruebas() && DB::connection('firebird')->transactionLevel() > 0) {
            DB::connection('firebird')->rollBack(0);
        }

        parent::tearDown();
    }

    public function test_admin_ingresa_con_la_clave_del_sistema_anterior(): void
    {
        $this->post('/login', ['username' => 'T.ADMIN', 'password' => self::CLAVE])
            ->assertRedirect(route('cuentas.index'));

        $this->assertAuthenticated();
        $this->assertSame('T.ADMIN', auth()->user()->username);
        $this->assertSame('ADMIN', auth()->user()->rol);

        $this->get('/cuentas')->assertOk()->assertSee('T.ADMIN');
    }

    public function test_almacen_ingresa_y_va_a_ajuste_de_stock(): void
    {
        $this->get('/registros')->assertRedirect('/login');

        $this->post('/login', ['username' => 'T.ALMACEN', 'password' => self::CLAVE])
            ->assertRedirect(route('ajuste.index'));

        $this->assertSame('ALMACEN', auth()->user()->rol);
        $this->get('/ajuste-stock')->assertOk();
        $this->get('/registros')->assertForbidden();
    }

    public function test_una_categoria_sin_rol_web_no_puede_ingresar(): void
    {
        $this->post('/login', ['username' => 'T.VENDEDOR', 'password' => self::CLAVE])
            ->assertSessionHasErrors(['username' => 'Tu usuario (VENDEDOR) no tiene acceso al sistema web. Solo ingresan ADMIN y ALMACEN.']);

        $this->assertGuest();
    }

    public function test_el_usuario_no_distingue_mayusculas_ni_espacios(): void
    {
        $this->post('/login', ['username' => ' t.admin ', 'password' => self::CLAVE]);

        $this->assertAuthenticated();
    }

    public function test_la_clave_si_distingue_mayusculas(): void
    {
        $this->post('/login', ['username' => 'T.ADMIN', 'password' => mb_strtolower(self::CLAVE)])
            ->assertSessionHasErrors(['username' => 'Usuario o contraseña incorrectos.']);

        $this->assertGuest();
    }

    public function test_usuario_inexistente(): void
    {
        $this->post('/login', ['username' => 'NO.EXISTE', 'password' => self::CLAVE])
            ->assertSessionHasErrors(['username' => 'Usuario o contraseña incorrectos.']);

        $this->assertGuest();
    }

    public function test_admin_vuelve_a_la_pagina_que_pidio(): void
    {
        $this->get('/registros')->assertRedirect('/login');

        $this->post('/login', ['username' => 'T.ADMIN', 'password' => self::CLAVE])
            ->assertRedirect('/registros');
    }

    public function test_bloquea_tras_varios_intentos_fallidos(): void
    {
        for ($i = 0; $i < LoginController::MAX_INTENTOS; $i++) {
            $this->post('/login', ['username' => 'T.ADMIN', 'password' => 'incorrecta']);
        }

        $this->post('/login', ['username' => 'T.ADMIN', 'password' => self::CLAVE])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('username'));
    }

    public function test_salir_cierra_la_sesion(): void
    {
        $this->post('/login', ['username' => 'T.ADMIN', 'password' => self::CLAVE]);
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/cuentas')->assertRedirect('/login');
    }

    public function test_los_usuarios_reales_tienen_la_estructura_esperada(): void
    {
        $admin = UsuarioLegacy::query()->where('NICK', 'SYSDBA')->first();

        $this->assertNotNull($admin, 'FBUSERSV4 debe tener al usuario SYSDBA.');
        $this->assertSame('ADMIN', $admin->rol);
    }

    public function test_las_claves_reales_usan_el_cifrado_legacy(): void
    {
        // Sin mostrar ninguna clave: cada CLAVE guardada debe volver a sí misma al descifrar y cifrar.
        $claves = DB::connection('firebird')->table('FBUSERSV4')->whereNotNull('CLAVE')->pluck('CLAVE');

        $this->assertNotEmpty($claves);

        foreach ($claves as $clave) {
            $clave = trim($clave);
            $this->assertSame($clave, CifradoLegacy::encriptar(CifradoLegacy::desencriptar($clave)));
        }
    }
}
