<?php

namespace Database\Seeders;

use App\Support\CifradoLegacy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Crea dos usuarios de PRUEBA en FBUSERSV4 (uno ADMIN y uno ALMACEN) para probar el login y los roles.
 *
 * Solo escribe si la base configurada es una copia cuyo nombre contiene "PRUEBAS": nunca en la base real.
 * Si el usuario ya existe, no lo cambia. Uso: php artisan db:seed
 */
class UsuariosPruebaSeeder extends Seeder
{
    /** Usuarios de prueba: NICK => [CATEGORIA, clave en texto plano (se guarda cifrada con cifrado.pas)]. */
    public const USUARIOS = [
        'PRUEBA.ADMIN' => ['ADMIN', 'Admin#2026'],
        'PRUEBA.ALMACEN' => ['ALMACEN', 'Almacen#2026'],
    ];

    public function run(): void
    {
        $conexion = DB::connection('firebird');
        $base = strtoupper((string) $conexion->getConfig('database'));

        if (! str_contains($base, 'PRUEBAS')) {
            $this->command?->warn('No se crean usuarios de prueba: la base no es una copia *PRUEBAS*.');

            return;
        }

        foreach (self::USUARIOS as $nick => [$categoria, $clave]) {
            if ($conexion->table('FBUSERSV4')->where('NICK', $nick)->exists()) {
                $this->command?->line("Ya existe {$nick}.");

                continue;
            }

            $conexion->table('FBUSERSV4')->insert([
                'NICK' => $nick,
                'CATEGORIA' => $categoria,
                'CLAVE' => CifradoLegacy::encriptar($clave),
                'NOMBRE' => 'Usuario de prueba',
                'APELLIDOPAT' => $categoria,
                'TURNO' => 0,
            ]);

            $this->command?->info("Creado {$nick} ({$categoria}).");
        }
    }
}
