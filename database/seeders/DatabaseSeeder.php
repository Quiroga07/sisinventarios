<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * No se siembran datos de inventario: la base legacy ya los contiene.
     * Los usuarios son los del sistema anterior (FBUSERSV4); aquí solo se agregan usuarios de prueba
     * en la copia *PRUEBAS* para probar los roles ADMIN y ALMACEN.
     */
    public function run(): void
    {
        $this->call(UsuariosPruebaSeeder::class);
    }
}
