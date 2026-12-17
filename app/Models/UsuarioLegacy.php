<?php

namespace App\Models;

use App\Models\Concerns\SoloLectura;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Usuario del sistema anterior (tabla FBUSERSV4). El sistema web usa los mismos usuarios y claves.
 *
 * - NICK es la clave primaria y el usuario de ingreso (también se graba como REGISTRO.NICK).
 * - CLAVE guarda la clave cifrada con App\Support\CifradoLegacy (no bcrypt).
 * - CATEGORIA define el rol web (ver config/inventario.php, "roles"): ADMIN o ALMACEN.
 *
 * @property string $NICK
 * @property ?string $CATEGORIA
 * @property-read string $username
 * @property-read string $name
 * @property-read ?string $rol
 */
class UsuarioLegacy extends FirebirdModel implements AuthenticatableContract
{
    use Authenticatable, SoloLectura;

    public const ADMIN = 'ADMIN';

    public const ALMACEN = 'ALMACEN';

    /** Largo de FBUSERSV4.NICK. */
    public const LARGO_NICK = 32;

    protected $table = 'FBUSERSV4';

    protected $primaryKey = 'NICK';

    protected $keyType = 'string';

    protected $hidden = ['CLAVE'];

    public function getAuthPasswordName(): string
    {
        return 'CLAVE';
    }

    /** FBUSERSV4 no tiene columna remember_token: "mantener sesión" no está disponible. */
    public function getRememberTokenName(): string
    {
        return '';
    }

    protected function username(): Attribute
    {
        return Attribute::get(fn () => trim((string) $this->NICK));
    }

    protected function name(): Attribute
    {
        return Attribute::get(function () {
            $nombre = trim(implode(' ', array_filter([
                trim((string) $this->NOMBRE),
                trim((string) $this->APELLIDOPAT),
                trim((string) $this->APELLIDOMAT),
            ])));

            return $nombre !== '' ? $nombre : $this->username;
        });
    }

    /** Rol web según CATEGORIA, o null si la categoría no tiene acceso (por ejemplo VENDEDOR). */
    protected function rol(): Attribute
    {
        return Attribute::get(fn () => self::rolDeCategoria($this->CATEGORIA));
    }

    public function esAdmin(): bool
    {
        return $this->rol === self::ADMIN;
    }

    public static function rolDeCategoria(?string $categoria): ?string
    {
        $categoria = mb_strtoupper(trim((string) $categoria));

        foreach (config('inventario.roles', []) as $rol => $categorias) {
            if (in_array($categoria, $categorias, true)) {
                return $rol;
            }
        }

        return null;
    }
}
