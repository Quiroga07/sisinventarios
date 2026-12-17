<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UsuarioLegacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login con los usuarios del sistema anterior (FBUSERSV4) usando el guard "web" de Laravel.
 *
 * La clave se valida con App\Auth\LegacyUserProvider (cifrado.pas, no bcrypt).
 * Solo ingresan las categorías con rol web (ADMIN o ALMACEN, ver config/inventario.php).
 */
class LoginController extends Controller
{
    /** Intentos fallidos permitidos por usuario e IP antes de bloquear un minuto. */
    public const MAX_INTENTOS = 5;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'username' => ['required', 'string', 'max:'.UsuarioLegacy::LARGO_NICK],
            'password' => ['required', 'string', 'max:255'],
        ], [], [
            'username' => 'usuario',
            'password' => 'contraseña',
        ]);

        $nick = mb_strtoupper(trim($datos['username']));
        $llave = Str::transliterate($nick.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS)) {
            throw ValidationException::withMessages([
                'username' => 'Demasiados intentos. Intenta de nuevo en '.RateLimiter::availableIn($llave).' segundos.',
            ]);
        }

        $proveedor = Auth::guard()->getProvider();
        $usuario = $proveedor->retrieveByCredentials(['username' => $nick]);

        if (! $usuario || ! $proveedor->validateCredentials($usuario, ['password' => $datos['password']])) {
            RateLimiter::hit($llave);

            throw ValidationException::withMessages([
                'username' => 'Usuario o contraseña incorrectos.',
            ]);
        }

        if ($usuario->rol === null) {
            throw ValidationException::withMessages([
                'username' => 'Tu usuario ('.trim((string) $usuario->CATEGORIA).') no tiene acceso al sistema web. Solo ingresan ADMIN y ALMACEN.',
            ]);
        }

        RateLimiter::clear($llave);
        Auth::login($usuario);
        $request->session()->regenerate();

        if ($usuario->esAdmin()) {
            return redirect()->intended(route('cuentas.index'));
        }

        // ALMACEN: la página pedida antes del login puede ser solo de ADMIN, así que va a su pantalla principal.
        $request->session()->forget('url.intended');

        return redirect()->route('ajuste.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
