# Examen final — caso y plan de trabajo del grupo

Examen final de Arquitectura de Software, 17/12/2026, 2 h 45 min (entrega hasta las 11:00). Repo: https://github.com/Quiroga07/sisinventarios

Insumos del docente en `docs/examen/insumos/`: `cifrado.pas`, `formSalidas.jpg`, `formTraslados.jpg`, `Buscador.jpg`, `salidas.xlsx`, `traslados.xlsx`.

## 1. Requerimientos del cliente (Market Campo Verde)

| # | Pedido | Insumo |
|---|---|---|
| a | Entrar con el **mismo usuario y clave del sistema anterior** (tabla `FBUSERSV4`). Rol **ADMIN**: acceso a todo. Rol **ALMACEN**: solo ajuste de stock, traslados y almacenes (entradas/salidas). | `cifrado.pas` (cifrado propio, **no bcrypt**) |
| b | Registrar **salidas y entradas** desde la web, usable en **celular o tablet**. | `formSalidas.jpg` |
| c | **Traslado** de productos entre almacenes. | `formTraslados.jpg` |
| d | Los registros del sistema nuevo deben ser **iguales** a los del sistema anterior (solo se hacen INSERT en `REGISTRO`). | `salidas.xlsx`, `traslados.xlsx` |
| — | Buscador de productos: varias cadenas separadas por `;` (todas deben coincidir) y selector de almacén/sucursal. | `Buscador.jpg` |
| — | Nota de arquitectura: Laravel es lento en hosting barato. Hay que plantear con la IA una arquitectura más simple (MVC, MVP, capas, microservicios…) o justificar que la actual responde a los pedidos. | — |

## 2. Decisión de arquitectura (propuesta)

Mantener el proyecto actual (Laravel 12) organizado **por capas sobre MVC**: rutas → controladores delgados → servicios de dominio (`app/Services`, PHP puro y probado) → acceso a Firebird. Reescribir en otro framework no cabe en 2 h 45 y perdería lo que ya funciona (transacciones reales con Firebird, ajuste de stock, 86 pruebas).

- El login con clave legacy se resuelve con un **UserProvider propio** de Laravel que valida con el algoritmo de `cifrado.pas`; Laravel no obliga a usar bcrypt.
- Para hosting barato: `composer install --no-dev --optimize-autoloader`, `php artisan config:cache route:cache view:cache`, OPcache activado, sesión y caché en archivos, CSS plano sin compilar.
- Microservicios se descartan: un solo cliente, una sola base, mucha complejidad para poco beneficio.

El documento formal va en `docs/arquitectura.md` (responsable: Steven).

## 3. Lo que generan los sistemas (según los Excel del docente)

### 3.1 Salida (Merma) — `salidas.xlsx`, 2 líneas, `TIPO_SESION = 3`

| Campo | Línea contrapartida | Línea producto |
|---|---|---|
| NOREG | 642953 | 642954 |
| DUAL | 642952 | 642952 |
| ULINK | `593109` (cuenta de la Merma) | `2080100000005` (producto) |
| DETALLE | `Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 7401005914546;` | `Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 NIU 74010059` (cortado a **64** caracteres) |
| CANTIDAD / MONTO | +4 / +4.8 | −4 / −4.8 |
| PC = PV | 1.2 | 1.2 |
| TURNO / NICK / CODIGO_VENDEDOR | 0 / SYSDBA / SYSDBA | igual |
| CALCULO / CANCELADO | 0 / 0 | igual |
| PU, SUBTOTAL, IGV, NUMOP, TIPOOPERACION, ESPRODUCTO | NULL | NULL |

**Diferencias con el código actual** (`LineasMovimiento`/`RegistrarMovimiento`):

1. El DUAL es un valor de `GENNROREG` tomado **antes** de las líneas; hoy el código usa el NOREG de la primera línea.
2. La contrapartida depende del **Detalle Mov.** (Merma → `593109`); hoy está fija en `5932`.
3. El DETALLE lleva tipo + glosa + `Doc Nº` + documento, y la línea del producto se corta a 64 caracteres.
4. `TURNO` sale del formulario (Mañana = 0); hoy es −1.
5. `TIPOOPERACION` va NULL; hoy es 0.
6. NICK y CODIGO_VENDEDOR son el usuario logueado; hoy los escribe el usuario a mano.

### 3.2 Traslado — `traslados.xlsx`, 3 líneas, `TIPO_SESION = 30`

| Campo | Origen | Destino | Diferencia |
|---|---|---|---|
| NOREG | 642955 | 642956 | 642957 |
| DUAL | 642955 (= primer NOREG) | 642955 | 642955 |
| ULINK | `2080100000053` | `2080100000054` | `2080100000054` (destino) |
| DETALLE | `TRASLADO A <detalle destino>` | `TRASLADO DE <detalle origen>` | `Dif. por traslado de productos <link origen> a <link destino>` |
| UNIDAD | NIU | NIU | NULL |
| CANTIDAD | −2 | +2 | NULL |
| MONTO = SUBTOTAL | −6.8 | +6.8 | 0 |
| PC = PV / PU = PU_OR | 3.4 / 4.5 | 3.4 / 4.5 | 3.4 / 4.5 |
| IGV | 0.18 | 0.18 | NULL |
| RESTO / ITEM / ESPRODUCTO / CANCELADO / TURNO | 0 / 0 / 1 / 0 / 0 | igual | igual |
| NICK | SYSDBA | SYSDBA | SYSDBA |
| PRODUCTO, CALCULO, CODIGO_VENDEDOR, TIPOOPERACION | NULL | NULL | NULL |

Hipótesis a verificar en la base (Juan): MONTO destino = cantidad destino × PC destino, y la línea de diferencia lleva lo que falta para que el DUAL sume 0: `|MONTO origen| − MONTO destino`.

## 4. Contrato entre los cuatro (no cambiar sin avisar)

| Petición | Datos | Responde | Backend |
|---|---|---|---|
| `GET /almacenes` | — | `[{link, detalle}]` | Juan |
| `GET /productos/buscar?q=ajinomen;gallina&almacen=20801` | `q` con `;` = todas las palabras (AND) | `[{noreg, link, producto, detalle, pu, stock, unidad}]` (máx. 50) | Juan |
| `GET /movimientos/tipos?clase=salida\|entrada` | — | `[{codigo, detalle, cuenta}]` (Merma, etc.) | Juan |
| `GET /almacen/nuevo` | — | vista de entradas/salidas | Juan (vista: Gilmer) |
| `POST /almacen` | `{clase: salida\|entrada, tipo_mov, glosa, documento, turno, fecha, items:[{producto: noreg, cantidad}]}` | redirige con `dual` o errores | Juan |
| `GET /traslados/nuevo` | — | vista de traslados | Steven (vista: Gilmer) |
| `POST /traslados` | `{origen: noreg, cantidad_origen, destino: noreg, cantidad_destino, fecha}` | `201 {dual, message}` o `422 {errors}` | Steven |
| `POST /login` | `{username, password}` | sesión con `rol` (ADMIN/ALMACEN) | Steven |

- **Roles.** ALMACEN entra solo a `/ajuste-stock*`, `/traslados*`, `/almacen*`, `/productos/buscar`, `/almacenes` y `/movimientos/tipos`. Todo lo demás es solo ADMIN. En las vistas: `auth()->user()->rol`.
- **Clases compartidas:**
  - `App\Support\CifradoLegacy::encriptar(string): string` y `::desencriptar(string): string` (Victor);
  - `App\Services\Almacen\LineasTraslado::construir(...)` (Steven);
  - `LineasMovimiento::construir(...)` ampliado (Juan).

## 5. Reparto

| Alumno | Rol | Entrega |
|---|---|---|
| Juan | BD + compatibilidad (d) + salidas/entradas backend (b) + buscador | `docs/db/compatibilidad.md`, servicios de salidas/entradas iguales al Excel, endpoints de búsqueda |
| Gilmer | Frontend responsivo | Login, menú por rol, pantallas de entradas/salidas y traslados, buscador reutilizable, `docs/prototipos/` |
| Steven | Laravel + arquitectura + integración | `docs/arquitectura.md`, login con `FBUSERSV4` y roles (a), traslados (c), rutas, merge final |
| Victor | Pruebas + cifrado | `CifradoLegacy` con pruebas primero, pruebas contra los Excel, roles y login; `docs/pruebas.md` |

## 6. Flujo Git

- Cada uno crea su rama desde `origin/backend`, que ya tiene estos documentos: `bd` (Juan), `frontend` (Gilmer), `tests` (Victor). Steven sigue en `backend`.
- Hacer commits pequeños con mensaje claro y `git push` cada 20–30 minutos.
- Steven integra en `master` a las **10:15** y a las **10:40**. A las **10:50** se congela el código: solo pruebas y documentación.
- Para no pisarse, cada archivo tiene un dueño:
  - `routes/web.php` y `config/auth.php`: Steven;
  - `resources/views/**` y `public/css/**`: Gilmer;
  - `tests/**` y `app/Support/CifradoLegacy.php`: Victor;
  - `app/Services/Almacen/LineasMovimiento.php`, `RegistrarMovimiento.php`, `AlmacenController.php` y `Cuenta.php` (scope buscar): Juan.

  Si necesitas tocar un archivo de otro, avísale por el grupo.
