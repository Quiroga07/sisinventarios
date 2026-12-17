# SisInventarios

Sistema de inventario web (Laravel 12, MVC por capas) sobre la base Firebird `store.fdb` / `STOREF`.
Interfaz responsiva para navegadores de Android, iOS, Windows y Linux.

Documentación del proyecto:
- Arquitectura (ADR-001 y optimización en hosting económico): [docs/arquitectura.md](docs/arquitectura.md)
- Reporte y matriz de pruebas (213 pruebas): [docs/pruebas.md](docs/pruebas.md)
- Guía del backend: [docs/backend.md](docs/backend.md)
- Compatibilidad de BD con el sistema legacy: [docs/db/compatibilidad.md](docs/db/compatibilidad.md)
- Prototipos responsivos: [docs/prototipos/README.md](docs/prototipos/README.md)

## Requisitos

- PHP 8.3 con `extension=pdo_firebird` habilitada en `php.ini`
- `fbclient.dll` junto a `php.exe` (o en el `PATH`), de la misma arquitectura (x64)
- Servidor Firebird (2.5, 3.0 o 4.0) con acceso a `store.fdb`
- Composer 2

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configura la conexión en `.env`:

```dotenv
DB_CONNECTION=firebird
DB_HOST=localhost
DB_PORT=3050
DB_DATABASE="C:/Ecorsasoft/STORE.FDB"
DB_USERNAME=SYSDBA
DB_PASSWORD=tu_clave
DB_CHARSET=UTF8
```

La base ya contiene metadata, datos y los usuarios: **no hay migraciones**.
Para probar los roles en una copia `*PRUEBAS*` puedes crear usuarios de prueba (el seeder `database/seeders/UsuariosPruebaSeeder.php` no escribe en ninguna base cuyo nombre no contenga `PRUEBAS`):

```bash
php artisan db:seed
```

| Usuario (`NICK`) | Clave | Rol (`CATEGORIA`) | Acceso |
|---|---|---|---|
| `PRUEBA.ADMIN` | `Admin#2026` | `ADMIN` | Acceso completo a todo el sistema |
| `PRUEBA.ALMACEN` | `Almacen#2026` | `ALMACEN` | Solo ajuste de stock, entradas/salidas, traslados y buscador |

### Modo embebido (sin clave de SYSDBA)

Si dejas `DB_HOST=` vacío, Laravel abre el archivo `.FDB` directamente con el motor embebido de Firebird 3.0,
sin pasar por el servidor ni pedir la clave de SYSDBA (`App\Database\FirebirdConnector`). Úsalo solo en tu PC y sobre una copia.
Junto a `fbclient.dll` (carpeta de `php.exe`) deben estar, copiados de `C:\Program Files\Firebird\Firebird_3_0`:
`plugins\engine12.dll`, `intl\fbintl.dll`, `intl\fbintl.conf`, `firebird.msg`, `ib_util.dll`, `icu*.dll`, `icudt52l.dat`,
`msvcp100.dll`, `msvcr100.dll` y `zlib1.dll`, más un `firebird.conf` con `ServerMode = SuperClassic`
(permite que `php artisan serve` y las pruebas abran la base a la vez). Mientras se usa así, no abras esa misma copia en FlameRobin.
Además, la base debe estar en formato de Firebird 3.0 (ODS 12): una base de Firebird 2.5 (ODS 11) da *unsupported on-disk structure*.

### Login (requerimiento a)

Se ingresa con los **mismos usuarios y claves del sistema de escritorio**, tabla `FBUSERSV4`:

- `NICK` es el usuario (no distingue mayúsculas ni espacios); la clave sí distingue mayúsculas.
- `CLAVE` está cifrada con el algoritmo propio de `cifrado.pas` (sustitución carácter por carácter, **no bcrypt**),
  portado en `App\Support\CifradoLegacy`. `App\Auth\LegacyUserProvider` (driver `legacy` en `config/auth.php`)
  compara `encriptar(clave ingresada)` con `CLAVE`. El modelo `App\Models\UsuarioLegacy` es de solo lectura.
- `CATEGORIA` define el rol web (`config/inventario.php`, `roles`):
  - **ADMIN**: entra a todo;
  - **ALMACEN**: solo a ajuste de stock, traslados, entradas/salidas y buscador; el resto responde 403 (middleware `rol`);
  - otras categorías (por ejemplo VENDEDOR) no ingresan. Para darles acceso de almacén: `INVENTARIO_CATEGORIAS_ALMACEN=ALMACEN,VENDEDOR`.
- Bloqueo de un minuto tras 5 intentos fallidos. No hay «mantener sesión» porque `FBUSERSV4` no tiene `remember_token`.

En Firebird 2.5, la gramática de esquema del paquete no funciona con Laravel 12. `App\Database\Schema\FirebirdSchemaGrammar`
la reemplaza: los `id` autoincrementales se crean con generador + trigger (`GEN_USERS_ID`, `TRG_USERS_ID_BI`) e
`insertGetId` usa `INSERT ... RETURNING`.
Sesión y caché usan archivos (`SESSION_DRIVER=file`, `CACHE_STORE=file`) y las colas son síncronas, para no crear tablas en la base.

## Uso y módulos

```bash
php artisan serve                  # local en esta PC
php artisan serve --host=0.0.0.0   # accesible desde celular/tablet en la misma red LAN
```

### Rutas exclusivas de `ADMIN`
- `/` muestra el estado de la conexión con Firebird (el rol `ALMACEN` es redirigido a `/ajuste-stock`).
- `/estado` devuelve el mismo estado en JSON (200 si conecta, 503 si no).
- `/cuentas` lista productos y cuentas contables (tabla `CUENTAS`) con búsqueda por descripción, código o LINK.
- `/cuentas/{NOREG}` muestra la ficha, sus subcuentas y sus movimientos.
- `/registros` lista los movimientos (tabla `REGISTRO`), por defecto de los últimos 30 días, con filtros de fecha, documento (`NUMOP`) y detalle.
- `/registros/{NOREG}` muestra un movimiento, las demás líneas de su operación (mismo `DUAL`) y el total de cuadre del asiento.
- `/control-registros` audita la integridad contable de los asientos en `REGISTRO` agrupados por `DUAL` (`SUM(MONTO) = 0`), con filtros por fechas, usuario (`NICK`), tipo de operación y solo descuadrados (`App\Services\ControlRegistros`).

### Módulos operativos (`ADMIN` y `ALMACEN`)
- `/ajuste-stock`: pantalla SPA para conteo físico y ajuste contra la cuenta `3707` (`App\Services\Almacen\AjustarStock`).
- `/almacen/nuevo`: formulario responsivo (celular, tablet y PC) de **entradas y salidas** compatibles con `salidas.xlsx` (`App\Services\Almacen\LineasEntradaSalida`, `RegistrarMovimiento`).
- `/traslados/nuevo`: formulario responsivo de **traslados entre almacenes/productos** compatibles con `traslados.xlsx` (`App\Services\Almacen\LineasTraslado`, `RegistrarTraslado`).
- `/almacenes` y `/productos/buscar`: **buscador compartido** (`BuscadorController` + `TerminosBusqueda` + modal `partials/buscador-producto.blade.php`) con selector de almacén (`CUENTAS.ULINK = 208`) y múltiples términos separados por `;` (`AND` en `DETALLE` o coincidencia exacta en `PRODUCTO`).

### Modelo de datos

- `CUENTAS.LINK` es el código único; `CUENTAS.ULINK` es el LINK del padre (plan de cuentas jerárquico). Los productos tienen `ESPRODUCTO = 1`.
- `REGISTRO.ULINK` apunta a `CUENTAS.LINK`. `REGISTRO.DUAL` agrupa las líneas de una operación.
- `CUENTAS.MONTO` y `CUENTAS.CANTIDAD` (saldo y stock) los recalculan los triggers `RECALCULO_*`.
- Los modelos `Cuenta`, `Registro` y `UsuarioLegacy` son **de solo lectura** (trait `SoloLectura`). Las escrituras en `REGISTRO` van únicamente por `AjustarStock`, `RegistrarMovimiento` y `RegistrarTraslado`.
- `REGISTRO.FECHADETALLE` y `REGISTRO.UNIDADPRODUCTO` son columnas calculadas (`COMPUTED BY`): no se insertan.
- `TIPO_SESION`: 0 sistema, 1 caja, 2 venta, 3 almacén, 4 servicios inicial, 5 liquidación, 7 carga inicial. Con dos dígitos, la unidad es el punto de venta (21 = venta en PV 1).

### Entradas, salidas (`/almacen/nuevo`) y traslados (`/traslados/nuevo`)

Compatibles columna por columna con el sistema legacy (ver [docs/db/compatibilidad.md](docs/db/compatibilidad.md)):

- **Entradas y salidas (`TIPO_SESION = 3`):** generan dos líneas por producto en `REGISTRO` (`LineasEntradaSalida` / `RegistrarMovimiento`) con `DUAL` tomado de `GENNROREG` antes de las líneas, contrapartida según motivo/configuración (p. ej. Merma → `593109`), `TURNO` del formulario y `NICK`/`CODIGO_VENDEDOR` del usuario logueado.
- **Traslados (`TIPO_SESION = 30`):** generan 3 líneas (`LineasTraslado` / `RegistrarTraslado`) con `DUAL = primer NOREG`: salida origen (`TRASLADO A ...`), entrada destino (`TRASLADO DE ...`) y línea de diferencia (`Dif. por traslado de productos ...`) para absorber diferencias de costo y garantizar suma `MONTO = 0`.
- Toda operación va en una sola transacción, bloqueando los productos con `SELECT ... WITH LOCK`, y los triggers `RECALCULO_R_*` actualizan `CUENTAS.CANTIDAD` y `CUENTAS.MONTO`.
- Stock negativo según configuración de la base/entorno (`config/inventario.php`).

### Optimización en hosting económico

Ver detalle en [docs/arquitectura.md](docs/arquitectura.md):

```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Mantener OPcache activo en PHP 8.3, `APP_DEBUG=false`, `SESSION_DRIVER=file`, `CACHE_STORE=file` y CSS plano (`public/css/app.css`, sin Vite en producción).

### Transacciones con pdo_firebird

Con PHP 8.2/8.3, `PDO::beginTransaction()` en modo autocommit **no aísla nada**: cada sentencia se confirma al instante y `rollBack()` no deshace.
`App\Database\FirebirdConnection` (registrada en `AppServiceProvider`) apaga el autocommit durante cada transacción y lo restaura al terminar.
`tests/Integration/FirebirdTransaccionesTest` verifica que el rollback funcione.

### Charset

Las columnas están en WIN1252. Mantén `DB_CHARSET=UTF8`: Firebird convierte el texto y el navegador recibe UTF-8.
Con `DB_CHARSET=WIN1252`, las tildes y la ñ se ven como `�`.

Para nuevas tablas, hereda de `App\Models\FirebirdModel` y declara `$table` y `$primaryKey` con los nombres reales (en MAYÚSCULAS).

## Pruebas

```bash
php artisan test                          # todas (213 pruebas, 1118 aserciones)
php artisan test --testsuite=Unit         # sin base de datos (114 pruebas)
php artisan test --testsuite=Feature      # validaciones HTTP y roles (49 pruebas)
php artisan test --testsuite=Integration  # contra copia *PRUEBAS* real (50 pruebas)
```

Consulta el detalle y la tabla completa de casos en [docs/pruebas.md](docs/pruebas.md).

Las pruebas **nunca usan la base de producción**: apuntan a una copia en `storage/firebird/STORE_PRUEBAS.FDB`
(o a la ruta de `DB_DATABASE_PRUEBAS`). Las pruebas de escritura además verifican que el nombre contenga `PRUEBAS`
y revierten todo al terminar. Si la copia no existe, las pruebas de integración se omiten.

Para crear o renovar la copia (con la contraseña de SYSDBA en `ISC_PASSWORD`):

```bash
set ISC_USER=SYSDBA
set ISC_PASSWORD=tu_clave
"C:\Program Files\Firebird\Firebird_3_0\gbak.exe" -b -g localhost:C:/Ecorsasoft/STORE.FDB storage/firebird/STORE_PRUEBAS.FBK
"C:\Program Files\Firebird\Firebird_3_0\gbak.exe" -rep storage/firebird/STORE_PRUEBAS.FBK localhost:C:/laragon/www/sisinventarios/storage/firebird/STORE_PRUEBAS.FDB
```
