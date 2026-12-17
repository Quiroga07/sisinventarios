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

El documento formal va en `docs/arquitectura.md` (responsable: Victor). Cada uno pega la sección «Arquitectura» de su prompt al iniciar con su IA, como pide el docente.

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

Regla a usar (verificable en la base con otros traslados): MONTO destino = cantidad destino × PC destino, y la línea de diferencia lleva lo que falta para que el DUAL sume 0: `|MONTO origen| − MONTO destino`.

## 4. Cómo nos repartimos: por requerimiento, no por capa

Cada uno hace **su función completa**: consulta a la base, servicio, controlador, vista responsiva y su prueba. Así nadie espera a otro y cada IA solo necesita el contexto de su parte (menos tokens). El proyecto ya trae patrones listos para copiar: `AjustarStock` (transacción + `GEN_ID` + `WITH LOCK`) y `LineasMovimiento` (líneas del asiento en PHP puro).

| Alumno | Requerimiento | Archivos que son suyos |
|---|---|---|
| **Steven** | (a) Login con `FBUSERSV4` + `cifrado.pas` + roles. Además, integrador (merge a `master`) | `app/Auth/**`, `app/Support/CifradoLegacy.php`, `app/Http/Middleware/**`, `app/Models/UsuarioLegacy.php`, `LoginController`, `config/auth.php`, `AppServiceProvider`, `routes/web.php` |
| **Juan** | (b) Entradas y salidas iguales a `salidas.xlsx` (d) | `routes/modulos/entradas-salidas.php`, `AlmacenController`, `RegistrarMovimiento`, `LineasMovimiento`, `TipoMovimiento`, `resources/views/almacen/**`, `docs/db/**` |
| **Gilmer** | (c) Traslados iguales a `traslados.xlsx` (d) + diseño general responsivo | `routes/modulos/traslados.php`, `TrasladoController`, `RegistrarTraslado`, `LineasTraslado`, `resources/views/traslados/**`, `resources/views/layouts/**`, `public/css/**`, `docs/prototipos/**` |
| **Victor** | Buscador compartido (`;` + almacén) + documento de arquitectura + pruebas de todo + entrega | `routes/modulos/buscador.php`, `BuscadorController`, `resources/views/partials/buscador-producto.blade.php`, `tests/**`, `docs/arquitectura.md`, `docs/pruebas.md`, `README.md` |

Si necesitas cambiar un archivo de otro (por ejemplo, el menú del layout o `config/inventario.php`), pídeselo por el grupo con el cambio exacto.

### Lo que se comparte (no cambiar sin avisar)

- **Usuario logueado:** `auth()->user()->username` (se graba en `NICK`) y `auth()->user()->rol` (`ADMIN` o `ALMACEN`).
- **Roles:**
  - ALMACEN: `/ajuste-stock*`, `/traslados*`, `/almacen*`, `/almacenes`, `/productos/buscar`;
  - ADMIN: todo.
- **Buscador** (Victor):
  - `GET /almacenes` → `[{link, detalle}]`;
  - `GET /productos/buscar?q=ajinomen;gallina&almacen=20801` → `[{noreg, link, producto, detalle, pu, pc, stock, unidad}]`;
  - en la vista: `@include('partials.buscador-producto', ['id' => 'origen'])`; al elegir, dispara en `document` el evento `producto-elegido` con `detail = {id, producto}`.
  - Mientras no esté listo, Juan y Gilmer usan la búsqueda que ya existe (`/almacen/productos`).
- **Menú** (layout de Gilmer): Ajuste de stock, Entradas/Salidas, Traslados (todos); Cuentas, Registro, Estado (solo ADMIN).

## 5. Horario (entrega 11:00)

| Hora | Qué |
|---|---|
| 08:30 | Todos: `git pull`, crear la rama, preparar el entorno (sección 6) y pegar el prompt en su IA |
| 08:40–10:10 | Cada uno construye su requerimiento. `git push` cada vez que algo funcione |
| 10:10 | Steven hace merge de las 4 ramas en `master`. Todos hacen `git pull origin master` y corrigen lo suyo |
| 10:10–10:40 | Terminar, pruebas y documentación |
| 10:40 | Segundo merge. Prueba en un celular real: `php artisan serve --host=0.0.0.0` y entrar con la IP de la PC |
| 10:50 | Se congela el código. Victor revisa el README; Steven manda el enlace del repo al WhatsApp del docente antes de las 11:00 |

## 6. Git y entorno

```
git clone https://github.com/Quiroga07/sisinventarios.git   (o git pull si ya lo tienes)
git switch -c <tu-rama> origin/master
composer install
copy .env.example .env
php artisan key:generate
```

- En `.env`: `DB_DATABASE` = ruta de **tu copia** del `.FDB`, `DB_PASSWORD` = tu clave de SYSDBA, `DB_CHARSET=UTF8`.
- Ramas: `login` (Steven), `entradas-salidas` (Juan), `traslados` (Gilmer), `buscador-pruebas` (Victor).
- Commits pequeños con mensaje claro, en español. Nunca subir `.env`, `vendor` ni `.FDB` (ya están en `.gitignore`).
