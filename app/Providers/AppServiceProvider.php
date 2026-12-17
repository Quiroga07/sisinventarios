<?php

namespace App\Providers;

use App\Database\FirebirdConnection;
use App\Database\FirebirdConnector;
use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Reemplaza la conexión del paquete xgrz/firebird-support por una con transacciones reales.
        // Este provider se registra después del del paquete, así que este resolver prevalece.
        Connection::resolverFor('firebird', function ($connection, $database, $prefix, $config) {
            return new FirebirdConnection($connection, $database, $prefix, $config);
        });

        // Conector propio: igual al del paquete, pero con DB_HOST vacío abre la base en modo embebido.
        $this->app->bind('db.connector.firebird', FirebirdConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
