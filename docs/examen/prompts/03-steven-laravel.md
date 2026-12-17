# Prompt para Steven — Laravel: arquitectura, login legacy con roles (a) y traslados (c)

**Rama:** `backend` (ya creada).

**Adjunta a tu IA:**
- `docs/examen/caso.md`
- `docs/backend.md`
- `docs/examen/insumos/cifrado.pas`
- `docs/examen/insumos/traslados.xlsx`
- `docs/examen/insumos/formTraslados.jpg`
- el DDL de `FBUSERSV4` que te pase Juan

---

ROL
Eres un arquitecto de software y programador experto en Laravel 12 (PHP 8.3) y Firebird 3.0 con sistemas legacy.

CONTEXTO
Sistema de inventarios web (Laravel 12, MVC por capas) sobre la base Firebird legacy STOREF.
- Nombres reales:
  - `NOREG` es la PK de CUENTAS y REGISTRO;
  - `CUENTAS.LINK` es el código único y `CUENTAS.ULINK` el padre;
  - `REGISTRO.ULINK` apunta a `CUENTAS.LINK`;
  - además: `ESPRODUCTO`, `TIPO_SESION`, `TIPOOPERACION` y el generador `GENNROREG`.
- Solo se hace INSERT en REGISTRO; los triggers RECALCULO_* actualizan el stock.
- Todo en una transacción (`$conexion->transaction`); las líneas de un DUAL suman MONTO = 0.
- Copia de trabajo: `storage/firebird/STORE_PRUEBAS.FDB`.
- Hoy el login usa la tabla `users` con bcrypt (`LoginController`, `config/auth.php`).
- Ejemplos de lo que ya funciona: `app/Services/Almacen/AjustarStock.php` (patrón de transacción + GEN_ID + `WITH LOCK`).

TAREA (una a la vez; espera mi OK entre pasos)

1. Arquitectura (máx. 15 min). Evalúa MVC, MVP, por capas y microservicios para este caso:
   - hosting barato;
   - login legacy sin bcrypt;
   - 4 requerimientos nuevos;
   - 2 h 45 de plazo.
   
   Recomienda una y escribe `docs/arquitectura.md` (formato ADR: contexto, opciones, decisión, consecuencias y optimizaciones para hosting barato: `config:cache`, `route:cache`, `view:cache`, OPcache, `--no-dev --optimize-autoloader`). La propuesta del grupo es mantener Laravel organizado por capas (ver `caso.md`, sección 2); justifícala o contradícela con argumentos.
2. Login con `FBUSERSV4` (requerimiento a):
   - modelo de solo lectura `App\Models\UsuarioLegacy` sobre FBUSERSV4 (implementa `Authenticatable`, con `getAuthIdentifierName` igual a la columna usuario);
   - `App\Auth\LegacyUserProvider` registrado en `AppServiceProvider` con `Auth::provider('legacy', ...)`;
   - `validateCredentials` compara `CifradoLegacy::encriptar($clave)` con la columna clave, con trim. La clase la hace Victor (contrato `App\Support\CifradoLegacy::encriptar/desencriptar`); si aún no la subió, usa la tabla de `cifrado.pas`;
   - `config/auth.php` con el provider `legacy`; sin "recordarme" (no hay `remember_token`);
   - accesor `rol` en el usuario (ADMIN/ALMACEN) según el DDL de Juan.
3. Roles: middleware `rol` (`->middleware('rol:ADMIN')`).
   - ALMACEN solo entra a `/ajuste-stock*`, `/traslados*`, `/almacen*`, `/productos/buscar`, `/almacenes` y `/movimientos/tipos`;
   - lo demás es ADMIN;
   - responde 403 con un mensaje claro.
4. Traslados (requerimiento c): `App\Services\Almacen\LineasTraslado` (clase pura) + `RegistrarTraslado` (en una transacción y con `WITH LOCK` en ambos productos) + `TrasladoController` (`GET /traslados/nuevo`, `POST /traslados` → `201 {dual, message}`). Debe generar EXACTAMENTE las 3 líneas de `traslados.xlsx` (ver la tabla 3.2 de `caso.md`):
   - `TIPO_SESION = 30`, DUAL = primer NOREG;
   - líneas "TRASLADO A <destino>" (−cantidad), "TRASLADO DE <origen>" (+cantidad) y "Dif. por traslado de productos <origen> a <destino>" (CANTIDAD NULL, MONTO = lo que falta para sumar 0);
   - IGV 0.18, PU = PU_OR = PV del producto, SUBTOTAL = MONTO, ESPRODUCTO 1, TURNO 0, NICK = usuario;
   - la fórmula de la línea de diferencia la confirma Juan.
5. Agrega a `routes/web.php` las rutas que te pasen Juan y Gilmer.
6. Integración:
   - a las 10:15 y a las 10:40 haz merge de `bd`, `frontend` y `tests` en `master`;
   - corre `php artisan test`;
   - prueba en el navegador con un usuario ADMIN y uno ALMACEN.

RESTRICCIONES
- No toques vistas (Gilmer), `LineasMovimiento`/`RegistrarMovimiento`/`AlmacenController` (Juan) ni `tests/` (Victor).
- Trabaja solo en el paso actual; no avances ni crees tablas.
- Si falta un dato, pregúntame.
- Pide confirmación antes de escribir en la base.

RESULTADO
Código funcionando, `docs/arquitectura.md` y una explicación breve de los archivos cambiados. Commits pequeños en `backend` y `git push` después de cada paso.
