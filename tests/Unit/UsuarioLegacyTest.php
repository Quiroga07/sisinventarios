<?php

namespace Tests\Unit;

use App\Auth\LegacyUserProvider;
use App\Models\UsuarioLegacy;
use App\Support\CifradoLegacy;
use LogicException;
use Tests\TestCase;

/**
 * Usuario de FBUSERSV4 y validación de clave legacy, sin base de datos (modelos en memoria).
 */
class UsuarioLegacyTest extends TestCase
{
    protected bool $autenticar = false;

    private function usuario(array $datos): UsuarioLegacy
    {
        return (new UsuarioLegacy)->forceFill($datos);
    }

    public function test_el_rol_sale_de_la_categoria(): void
    {
        $this->assertSame('ADMIN', UsuarioLegacy::rolDeCategoria('ADMIN'));
        $this->assertSame('ALMACEN', UsuarioLegacy::rolDeCategoria(' almacen '));
        $this->assertNull(UsuarioLegacy::rolDeCategoria('VENDEDOR'));
        $this->assertNull(UsuarioLegacy::rolDeCategoria(null));
        $this->assertNull(UsuarioLegacy::rolDeCategoria(''));
    }

    public function test_se_puede_dar_acceso_de_almacen_a_otra_categoria(): void
    {
        config(['inventario.roles.ALMACEN' => ['ALMACEN', 'VENDEDOR']]);

        $this->assertSame('ALMACEN', UsuarioLegacy::rolDeCategoria('VENDEDOR'));
    }

    public function test_usuario_nombre_y_rol(): void
    {
        $u = $this->usuario(['NICK' => 'SYSDBA', 'CATEGORIA' => 'ADMIN', 'NOMBRE' => 'Ana ', 'APELLIDOPAT' => 'Ríos']);

        $this->assertSame('SYSDBA', $u->username);
        $this->assertSame('Ana Ríos', $u->name);
        $this->assertSame('ADMIN', $u->rol);
        $this->assertTrue($u->esAdmin());
        $this->assertSame('SYSDBA', $u->getAuthIdentifier());
    }

    public function test_sin_nombre_muestra_el_usuario(): void
    {
        $this->assertSame('MAGALY.A.', $this->usuario(['NICK' => 'MAGALY.A.'])->name);
    }

    public function test_la_clave_es_la_columna_clave_y_no_se_expone(): void
    {
        $u = $this->usuario(['NICK' => 'X', 'CLAVE' => 'abc']);

        $this->assertSame('CLAVE', $u->getAuthPasswordName());
        $this->assertSame('abc', $u->getAuthPassword());
        $this->assertArrayNotHasKey('CLAVE', $u->toArray());
    }

    public function test_no_usa_remember_token(): void
    {
        $u = $this->usuario(['NICK' => 'X']);
        $u->setRememberToken('token');

        $this->assertNull($u->getRememberToken());
    }

    public function test_es_de_solo_lectura(): void
    {
        $this->expectException(LogicException::class);

        $this->usuario(['NICK' => 'X'])->save();
    }

    public function test_valida_la_clave_con_el_cifrado_legacy(): void
    {
        $proveedor = new LegacyUserProvider;
        $u = $this->usuario(['NICK' => 'X', 'CLAVE' => CifradoLegacy::encriptar('Clave#2026')]);

        $this->assertTrue($proveedor->validateCredentials($u, ['password' => 'Clave#2026']));
        $this->assertFalse($proveedor->validateCredentials($u, ['password' => 'clave#2026']), 'distingue mayúsculas');
        $this->assertFalse($proveedor->validateCredentials($u, ['password' => 'Otra']));
        $this->assertFalse($proveedor->validateCredentials($u, ['password' => '']));
    }

    public function test_no_acepta_la_clave_cifrada_tal_cual(): void
    {
        $cifrada = CifradoLegacy::encriptar('Clave#2026');
        $u = $this->usuario(['NICK' => 'X', 'CLAVE' => $cifrada]);

        $this->assertFalse((new LegacyUserProvider)->validateCredentials($u, ['password' => $cifrada]));
    }

    public function test_usuario_sin_clave_no_entra(): void
    {
        $u = $this->usuario(['NICK' => 'X', 'CLAVE' => null]);

        $this->assertFalse((new LegacyUserProvider)->validateCredentials($u, ['password' => 'x']));
    }

    public function test_normaliza_el_nick(): void
    {
        $this->assertSame('GINA.KATHERINE', LegacyUserProvider::normalizar('  gina.katherine '));
        $this->assertNull(LegacyUserProvider::normalizar(''));
        $this->assertNull(LegacyUserProvider::normalizar(str_repeat('A', 33)), 'más largo que FBUSERSV4.NICK');
    }
}
