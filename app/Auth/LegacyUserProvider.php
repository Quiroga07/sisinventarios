<?php

namespace App\Auth;

use App\Models\UsuarioLegacy;
use App\Support\CifradoLegacy;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;

/**
 * Autentica contra FBUSERSV4 con el cifrado del sistema anterior (cifrado.pas), en lugar de bcrypt.
 *
 * Se registra en AppServiceProvider como driver "legacy" y se usa en config/auth.php.
 * Es de solo lectura: no guarda tokens ni vuelve a cifrar claves.
 */
class LegacyUserProvider implements UserProvider
{
    public function retrieveById($identifier): ?UsuarioLegacy
    {
        $nick = self::normalizar((string) $identifier);

        return $nick === null ? null : UsuarioLegacy::query()->where('NICK', $nick)->first();
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?UsuarioLegacy
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        // FBUSERSV4 no tiene remember_token.
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?UsuarioLegacy
    {
        return $this->retrieveById($credentials['username'] ?? '');
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials): bool
    {
        $clave = (string) ($credentials['password'] ?? '');
        $guardada = trim((string) $user->getAuthPassword());

        if ($clave === '' || $guardada === '') {
            return false;
        }

        return hash_equals($guardada, CifradoLegacy::encriptar($clave));
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        // Las claves siguen con el cifrado legacy para que el sistema anterior las siga aceptando.
    }

    /** NICK en mayúsculas y sin espacios; null si no cabe en la columna (Firebird daría "string right truncation"). */
    public static function normalizar(string $nick): ?string
    {
        $nick = mb_strtoupper(trim($nick));

        return $nick === '' || mb_strlen($nick) > UsuarioLegacy::LARGO_NICK ? null : $nick;
    }
}
