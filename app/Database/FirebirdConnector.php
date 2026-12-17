<?php

namespace App\Database;

use Xgrz\Firebird\FirebirdConnector as BaseFirebirdConnector;

/**
 * Conector Firebird que además permite el modo embebido.
 *
 * - Con DB_HOST (lo normal): se conecta al servidor, "firebird:dbname=localhost/3050:C:/ruta/base.fdb".
 * - Con DB_HOST vacío: abre el archivo directamente con el motor embebido de fbclient,
 *   "firebird:dbname=C:/ruta/base.fdb". No pasa por el servidor ni pide la clave de SYSDBA.
 *   Solo para desarrollo local sobre una copia; requiere plugins/engine12.dll junto a fbclient.dll
 *   y un firebird.conf con ServerMode = SuperClassic para que varios procesos compartan la base.
 */
class FirebirdConnector extends BaseFirebirdConnector
{
    protected function getDsn(array $config): string
    {
        if (filled($config['host'] ?? null)) {
            return parent::getDsn($config);
        }

        $dsn = "firebird:dbname={$config['database']};";

        if (filled($config['role'] ?? null)) {
            $dsn .= "role={$config['role']};";
        }

        if (filled($config['charset'] ?? null)) {
            $dsn .= "charset={$config['charset']};";
        }

        return $dsn;
    }
}
