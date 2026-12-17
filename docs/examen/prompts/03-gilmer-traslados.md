# Gilmer — Diseño responsivo + (c) Traslados entre almacenes, compatibles con el sistema anterior (d)

**Inicio:**

```
git pull
git switch -c traslados origin/master
```

**Adjunta a tu IA:**
- `docs/examen/caso.md`
- `docs/examen/insumos/formTraslados.jpg`
- `docs/examen/insumos/traslados.xlsx`

---

ROL
Eres un desarrollador full stack experto en Laravel 12 (PHP 8.3), Blade, CSS responsivo y Firebird 3.0.

ARQUITECTURA (decidida por el grupo; respétala)
- MVC por capas en Laravel: rutas → controlador delgado → servicio de dominio en PHP puro → Firebird con el query builder.
- Vistas Blade con CSS plano en `public/css/app.css` (sin Vite ni compilación), mobile first.

CONTEXTO
- Base Firebird legacy STOREF (trabaja sobre tu copia).
- Nombres reales:
  - `NOREG` es la PK;
  - `CUENTAS.LINK` es el código único y `ULINK` el padre;
  - `REGISTRO.ULINK` apunta a `CUENTAS.LINK`;
  - el generador es `GENNROREG`.
- Solo INSERT en REGISTRO; los triggers actualizan el stock. Todo en una transacción; las líneas de un DUAL suman MONTO = 0.
- Patrón a copiar: `app/Services/Almacen/AjustarStock.php` (transacción, `SELECT ... WITH LOCK`, `GEN_ID(GENNROREG, 1)`) y `LineasMovimiento.php` (líneas en PHP puro).
- Usuario logueado: `auth()->user()->username` y `auth()->user()->rol` (ADMIN/ALMACEN, lo hace Steven).

TAREA (un paso a la vez)

1. Diseño general (máx. 25 min):
   - `resources/views/layouts/app.blade.php` y `public/css/app.css`, mobile first;
   - menú hamburguesa en celular, botones grandes para el dedo, colores profesionales;
   - menú: Ajuste de stock, Entradas/Salidas (`almacen.create`), Traslados (con `url('/traslados/nuevo')`, no con `route()`, porque esa ruta aún no existe y rompería las páginas de los demás), y solo si el rol es ADMIN: Cuentas, Registro y Estado (`@if(auth()->user()->rol === 'ADMIN')`);
   - guarda un boceto en `docs/prototipos/`;
   - commit y push apenas esté: los demás lo usan.
2. `app/Services/Almacen/LineasTraslado.php` (clase pura): genera EXACTAMENTE las 3 líneas de `traslados.xlsx` (tabla 3.2 de `caso.md`):
   - `TIPO_SESION = 30`, DUAL = NOREG de la primera línea;
   - origen: ULINK producto origen, DETALLE `"TRASLADO A {detalle destino}"`, CANTIDAD −cantidad origen, MONTO = −cantidad × PC origen;
   - destino: `"TRASLADO DE {detalle origen}"`, +cantidad destino, MONTO = cantidad destino × PC destino;
   - diferencia: ULINK destino, DETALLE `"Dif. por traslado de productos {link origen} a {link destino}"`, CANTIDAD NULL, MONTO = −(MONTO origen + MONTO destino), para que el total sea 0;
   - comunes: IGV 0.18 (NULL en la línea de diferencia), PC = PV = PC del producto, PU = PU_OR = PV del producto, SUBTOTAL = MONTO, ESPRODUCTO 1, ITEM 0, RESTO 0, CANCELADO 0, TURNO 0, NICK = usuario, y PRODUCTO, CALCULO, CODIGO_VENDEDOR y TIPOOPERACION en NULL.
3. `app/Services/Almacen/RegistrarTraslado.php`:
   - una transacción;
   - bloquea ambos productos con `WITH LOCK`;
   - valida que sean productos (`ESPRODUCTO = 1`), distintos, con cantidades > 0 y stock suficiente en origen;
   - toma 3 NOREG con `GEN_ID`;
   - inserta las 3 líneas y verifica que la suma de MONTO sea 0.
4. `TrasladoController` + rutas en `routes/modulos/traslados.php`: `GET /traslados/nuevo` (`traslados.create`) y `POST /traslados` (`traslados.store`) → `201 {dual, message}` / `422 {errors}`.
5. Vista `traslados/create.blade.php` según `formTraslados.jpg`, responsiva:
   - Almacén y Producto origen, Cantidad origen + unidad;
   - Almacén y Producto destino, Cantidad destino;
   - Fecha;
   - Trasladar y Cerrar;
   - mensaje con el DUAL.
   
   Para buscar productos usa por ahora `/ajuste-stock/productos?q=`; cuando Victor suba el buscador, cámbialo por `@include('partials.buscador-producto', ['id' => 'origen'])` y `['id' => 'destino']`.
6. Prueba unitaria `tests/Unit/LineasTrasladoTest.php` con los valores de `traslados.xlsx`. Luego haz un traslado en tu copia y compáralo con `select * from registro where dual = ?`.

RESTRICCIONES
- Solo toca los archivos de traslados, `layouts/**`, `public/css/**`, `docs/prototipos/**` y tu prueba.
- No toques login, `routes/web.php`, entradas/salidas ni el buscador (son de otros compañeros).
- Si falta un dato, pregúntame.
- Pide confirmación antes de escribir en la base.
- Trabaja solo en el paso actual.

RESULTADO
Traslados funcionando en celular y PC, con registros iguales al sistema anterior. Commit y `git push -u origin traslados` después de cada paso.
