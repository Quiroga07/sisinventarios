# Steven — (a) Login con usuarios del sistema anterior y roles + integración

**Inicio:**

```
git pull
git switch -c login origin/master
```

**Adjunta a tu IA:**
- `docs/examen/caso.md`
- `docs/examen/insumos/cifrado.pas`

---

ROL
Eres un arquitecto y programador experto en Laravel 12 (PHP 8.3) y Firebird 3.0 con sistemas legacy.

ARQUITECTURA (decidida por el grupo; respétala)
- MVC por capas en Laravel: rutas → controlador delgado → servicio de dominio en PHP puro (`app/Services`, `app/Support`) → acceso a Firebird con el query builder.
- Elegida por ser simple, mantenible y apta para hosting barato (`config:cache`, `route:cache`, OPcache).
- El login legacy no usa bcrypt: se resuelve con un UserProvider propio de Laravel.

CONTEXTO
- Base Firebird legacy STOREF; trabaja sobre tu copia del `.FDB`.
- Hoy el login usa la tabla `users` con bcrypt (`app/Http/Controllers/Auth/LoginController.php`, `config/auth.php`, `app/Models/User.php`).
- El cliente quiere entrar con su MISMO usuario y clave del sistema anterior, guardados en la tabla `FBUSERSV4`, con la clave cifrada por el algoritmo de `cifrado.pas`: sustitución carácter por carácter; los caracteres que no están en la tabla quedan iguales.
- Rol ADMIN: todo. Rol ALMACEN: solo `/ajuste-stock*`, `/traslados*`, `/almacen*`, `/almacenes` y `/productos/buscar`.

TAREA (un paso a la vez; muéstrame qué cambiaste y espera mi OK)

1. Dame la consulta para ver la estructura y 3 filas de `FBUSERSV4` (`select first 3 * from FBUSERSV4`) y dime qué columnas son usuario, clave y rol. No sigas hasta que te pase el resultado.
2. `app/Support/CifradoLegacy.php` con `encriptar(string): string` y `desencriptar(string): string`, portados exactamente de `cifrado.pas` (usa un arreglo de mapeo, no 95 `if`).
3. `app/Models/UsuarioLegacy.php`:
   - de solo lectura sobre `FBUSERSV4`, implementa `Authenticatable`;
   - identificador = columna usuario;
   - accesores `username` y `rol` (ADMIN/ALMACEN según la columna real);
   - sin `remember_token`.
4. `app/Auth/LegacyUserProvider.php`:
   - `retrieveByCredentials` busca por usuario (`trim`, mayúsculas);
   - `validateCredentials` compara `CifradoLegacy::encriptar($clave)` con la clave guardada (con trim);
   - regístralo en `AppServiceProvider` con `Auth::provider('legacy', ...)` y úsalo en `config/auth.php`;
   - quita "recordarme" del login.
5. Middleware `app/Http/Middleware/VerificarRol.php` con alias `rol` en `bootstrap/app.php`. En `routes/web.php`, agrupa Estado, Cuentas y Registro con `->middleware('rol:ADMIN')` (lo demás ya está para ambos roles). Sin permiso responde 403 con un mensaje claro.
6. Prueba en el navegador con un usuario ADMIN y uno ALMACEN reales de `FBUSERSV4`.

RESTRICCIONES
- No toques vistas (salvo quitar "recordarme" en `auth/login.blade.php`).
- No toques `routes/modulos/**`, almacén, traslados, buscador ni `tests/` (son de otros compañeros).
- No crees tablas ni migraciones.
- Pide confirmación antes de ejecutar algo que escriba en la base.
- Trabaja solo en el paso actual.

RESULTADO
Login funcionando con las claves del sistema anterior y los roles aplicados. Commit y `git push -u origin login` después de cada paso.

DESPUÉS (integrador)
- A las 10:10 y a las 10:40 haz merge en `master` de `entradas-salidas`, `traslados`, `buscador-pruebas` y `login`.
- Corre `php artisan test` y prueba todo con los dos roles.
- A las 10:55 envía el enlace del repo al WhatsApp del docente.
