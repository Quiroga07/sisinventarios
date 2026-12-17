<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta a ciertos roles: ->middleware('rol:ADMIN') o ->middleware('rol:ADMIN,ALMACEN').
 *
 * ADMIN entra a todo; ALMACEN solo a ajuste de stock, traslados, entradas/salidas y buscador (routes/web.php).
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $rol = $request->user()?->rol;

        if ($rol !== null && in_array($rol, $roles, true)) {
            return $next($request);
        }

        // La portada es solo de ADMIN: a ALMACEN se le lleva a su pantalla principal en vez de mostrarle un error.
        if ($rol !== null && $request->routeIs('estado') && ! $request->expectsJson()) {
            return redirect()->route('ajuste.index');
        }

        abort(403, 'Tu rol ('.($rol ?? 'sin rol').') no tiene permiso para entrar a esta opción.');
    }
}
