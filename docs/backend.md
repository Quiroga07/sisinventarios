# Backend (Laravel 12) — guía para el equipo

Responsable: Steven (rol Laravel). Rama de trabajo: `backend`.

Esta guía resume cómo está armado el backend del proyecto base y cómo extenderlo rápido cuando llegue el caso del examen. La estructura de la base la documenta el rol de BD; aquí solo va lo que el código usa.

## 1. Mapa del código

| Ruta | Controlador | Servicio / modelo | Tabla | Vista |
|---|---|---|---|---|
| `GET /login`, `POST /login`, `POST /logout` | `Auth/LoginController` | `Auth/LegacyUserProvider`, `Models/UsuarioLegacy`, `Support/CifradoLegacy` | `FBUSERSV4` | `auth/login` |
| `GET /` y `GET /estado` | `EstadoController` | `Services/EstadoBaseDatos` | — | `estado` |
| `GET /cuentas`, `GET /cuentas/{noreg}` | `CuentaController` | `Models/Cuenta` (solo lectura) | `CUENTAS` | `cuentas/index`, `cuentas/show` |
| `GET /registros`, `GET /registros/{noreg}` | `RegistroController` | `Models/Registro` (solo lectura) | `REGISTRO` | `registros/index`, `registros/show` |
| `GET /almacen/nuevo`, `GET /almacen/productos`, `POST /almacen` | `AlmacenController` | `Services/Almacen/RegistrarMovimiento` | `REGISTRO` | `almacen/create` |
| `GET /ajuste-stock`, `GET /ajuste-stock/productos`, `POST /ajuste-stock` | `AjusteStockController` | `Services/Almacen/AjustarStock` | `CUENTAS` + `REGISTRO` | `ajuste-stock/index` |

Todas las rutas, salvo el login, están dentro de `Route::middleware('auth')` en `routes/web.php`.

Piezas de soporte:

- `app/Database/FirebirdConnection.php`: apaga el autocommit de `pdo_firebird` durante cada transacción. Sin esto, `rollBack()` no deshace nada.
- `app/Models/FirebirdModel.php`: base de los modelos (sin timestamps, sin autoincremento).
- `app/Models/Concerns/SoloLectura.php`: impide `save()` y `delete()` desde Eloquent en `Cuenta` y `Registro`. Las escrituras van por servicios con `DB::table(...)->insert(...)`.
- `app/Services/Almacen/LineasMovimiento.php`: arma las dos líneas del asiento. No toca la base, así que se prueba con pruebas unitarias.
- `config/inventario.php`: cuentas, generador y valores fijos (`TIPO_SESION = 3`, `TIPOOPERACION = 0`, `TURNO = -1`).

## 2. Nombres reales que usa el código

Los nombres de la guía teórica (`es_producto`, `link` como PK, `norec`, `registro.link`) **no existen** en la base y dan error -206 (*Column unknown*). El código usa estos:

| Concepto | Nombre real |
|---|---|
| Clave primaria de `CUENTAS` y `REGISTRO` | `NOREG` (el modelo la declara como `$primaryKey`) |
| Código único de la cuenta o producto | `CUENTAS.LINK` (clave lógica) |
| Cuenta padre / cuenta del movimiento | `CUENTAS.ULINK` / `REGISTRO.ULINK` → `CUENTAS.LINK` |
| Es producto | `ESPRODUCTO = 1` |
| Afectación SUNAT | `TIPOOPERACION` (sin guion bajo) |
| Origen del movimiento | `TIPO_SESION` (con guion bajo; 3 = almacén) |
| Generador de `NOREG` y `DUAL` | `GENNROREG` |
| Cuenta de stock (padre de los productos) | `20801` |
| Contrapartida del ajuste | `3707` (Sobrante y faltante) |
| Contrapartida de salidas/sobrantes de almacén | `5932` (Utilidades Empresa) |

En el código las tablas y columnas van en **MAYÚSCULAS** (`'CUENTAS'`, `'NOREG'`), igual que en Firebird.

## 3. Flujo del ajuste de stock

1. El frontend pide `GET /ajuste-stock/productos?q=texto`. `AjusteStockController::productos` filtra `ULINK = 20801` y `ESPRODUCTO = 1` y busca por `DETALLE` (CONTAINING), `PRODUCTO`, `LINK` o `CODIGOS` (`Cuenta::scopeBuscar`).
2. El usuario elige un producto e ingresa el stock contado. El frontend envía `POST /ajuste-stock` con `{producto: NOREG, stock}`.
3. `AjustarStock::ejecutar` abre **una sola transacción** y:
   1. verifica que exista la cuenta `3707`;
   2. lee el producto con `SELECT ... WITH LOCK` (nadie más lo modifica mientras tanto);
   3. calcula `diferencia = contado − actual`; si es 0, responde 422 y no graba nada;
   4. pide dos números a `GEN_ID(GENNROREG, 1)`: el primero es el `NOREG` de la contrapartida y también el `DUAL`; el segundo es el `NOREG` de la línea del producto;
   5. arma las dos líneas con `LineasMovimiento::construir` (monto = cantidad × `PC`);
   6. comprueba que la suma de `MONTO` sea 0 (si no, lanza excepción y hace rollback);
   7. inserta las dos líneas en `REGISTRO`;
   8. los triggers `RECALCULO_R_INSERTAR` actualizan `CUENTAS.CANTIDAD`, y el servicio la vuelve a leer para devolverla.
4. Si algo falla en cualquier paso, la transacción se revierte completa.

Nunca ejecutar `UPDATE CUENTAS SET CANTIDAD = ...` desde el código: el stock lo mantienen los triggers.

## 4. Contrato con el frontend

| Petición | Respuesta |
|---|---|
| `GET /ajuste-stock/productos?q=texto` (header `Accept: application/json`) | `200` con lista de hasta 50: `[{noreg, producto, detalle, unidad, cantidad}]` |
| `POST /ajuste-stock` con JSON `{producto, stock}` y header `X-CSRF-TOKEN` | `201`: `{dual, noregs, tipo, diferencia, stock_anterior, stock_nuevo, message, url}` |
| | `422`: `{message, errors}` (validación, producto inválido o diferencia 0) |
| | `409`: otro usuario está modificando el producto |
| | `419`: la sesión o el token CSRF expiró |

Validación de `stock`: obligatorio, numérico, hasta 4 decimales, entre 0 y 999999.

## 5. Cómo agregar una funcionalidad nueva (checklist del examen)

1. **Ruta** en `routes/web.php`, dentro del grupo `auth`, con nombre (`->name('...')`). Acordar el nombre y los campos con el frontend antes de empezar.
2. **Controlador**: validar con `$request->validate([...])` y mensajes en español. Mantenerlo delgado; la lógica va en un servicio.
3. **Lectura**: `Cuenta::query()` o `Registro::query()` con los scopes existentes (`buscar`, `tipo`, `entreFechas`, `tipoSesion`, `recientes`).
4. **Escritura**: un servicio en `app/Services/` que
   - use `$conexion->transaction(function () { ... })` sobre la conexión `firebird`;
   - tome los `NOREG` con `GEN_ID(GENNROREG, 1)`;
   - inserte en `REGISTRO` con `DB::table('REGISTRO')->insert([...])`, copiando el patrón de las líneas existentes con `TIPO_SESION = 3`;
   - deje cada asiento con suma de `MONTO` igual a 0.
5. **Respuesta**: JSON si la pantalla es SPA (como el ajuste) o una vista Blade.
6. **Prueba**: lógica pura en `tests/Unit`; escritura en `tests/Integration` (solo corre sobre una copia cuyo nombre contenga `PRUEBAS` y revierte al terminar).
7. **Commit pequeño** en la rama `backend`, `git push`, y avisar al grupo para integrar en `master`.

### Si el docente pide la tabla aparte `inventario`

La guía menciona una variante que guarda cada ajuste en una tabla propia (fecha, hora, usuario, cambio, producto, cantidad y motivo). Si se pide:

- crear la tabla con una migración de Laravel (en minúsculas, como `users`), corriéndola solo sobre la copia de la base;
- insertar la fila **dentro de la misma transacción** de `AjustarStock`, para que se guarde o se descarte junto con las líneas de `REGISTRO`;
- agregar el campo `motivo` a la validación del controlador y al formulario.

## 6. Problemas comunes del entorno

| Síntoma | Causa y solución |
|---|---|
| `could not find driver` | Falta `extension=pdo_firebird` en `php.ini`. |
| Error al conectar aunque el driver carga | Falta `fbclient.dll` (64 bits) junto a `php.exe`. Copiarlo de `C:\Program Files\Firebird\Firebird_3_0\`. |
| Error de sesión o "No application encryption key" | Correr `php artisan key:generate`. |
| Tildes y ñ se ven como `�` | Dejar `DB_CHARSET=UTF8` en `.env`. WIN1252 es el charset de las columnas, no el de la conexión. |
| `Column unknown` (-206) | Se usó un nombre de la guía teórica. Ver la tabla de la sección 2. |
| `lock conflict` / respuesta 409 | Otro usuario tiene el producto bloqueado. Reintentar. |
