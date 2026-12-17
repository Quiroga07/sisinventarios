<?php

namespace Tests\Unit;

use App\Database\FirebirdConnector;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * DSN de la conexión: con servidor (DB_HOST) o embebido (DB_HOST vacío, sin clave de SYSDBA).
 */
class FirebirdConnectorTest extends TestCase
{
    private function dsn(array $config): string
    {
        $metodo = new ReflectionMethod(FirebirdConnector::class, 'getDsn');

        return $metodo->invoke(new FirebirdConnector, $config);
    }

    public function test_con_host_usa_el_servidor(): void
    {
        $this->assertSame(
            'firebird:dbname=localhost/3050:C:/bases/STORE.FDB;charset=UTF8;',
            $this->dsn(['host' => 'localhost', 'port' => '3050', 'database' => 'C:/bases/STORE.FDB', 'charset' => 'UTF8', 'role' => null]),
        );
    }

    public function test_sin_host_abre_el_archivo_en_modo_embebido(): void
    {
        $this->assertSame(
            'firebird:dbname=C:/bases/STORE_PRUEBAS.FDB;charset=UTF8;',
            $this->dsn(['host' => '', 'port' => '3050', 'database' => 'C:/bases/STORE_PRUEBAS.FDB', 'charset' => 'UTF8', 'role' => null]),
        );
    }

    public function test_embebido_con_rol(): void
    {
        $this->assertSame(
            'firebird:dbname=C:/b.fdb;role=LECTOR;charset=UTF8;',
            $this->dsn(['host' => null, 'database' => 'C:/b.fdb', 'charset' => 'UTF8', 'role' => 'LECTOR']),
        );
    }
}
