# Prompt para Juan — Base de datos, compatibilidad (d) y salidas/entradas (b)

**Antes de empezar, en tu carpeta del repo:**

```
git fetch origin
git switch -c bd origin/backend
```

**Adjunta a tu IA:**
- `docs/examen/caso.md`
- `docs/backend.md`
- `docs/examen/insumos/salidas.xlsx`
- `docs/examen/insumos/formSalidas.jpg`
- `docs/examen/insumos/Buscador.jpg`
- el DDL de STOREF (FlameRobin → Properties → DDL)

---

ROL
Eres un experto en Firebird 3.0 y Laravel 12 (PHP 8.3) trabajando sobre un sistema legacy.

CONTEXTO
Sistema de inventarios web (Laravel 12, MVC por capas) sobre la base Firebird legacy STOREF (charset de columnas WIN1252; conexión Laravel con DB_CHARSET=UTF8).
- Nombres reales:
  - `NOREG` es la PK de CUENTAS y REGISTRO;
  - `CUENTAS.LINK` es el código único y `CUENTAS.ULINK` el padre;
  - `REGISTRO.ULINK` apunta a `CUENTAS.LINK`;
  - además: `ESPRODUCTO`, `TIPO_SESION`, `TIPOOPERACION` y el generador `GENNROREG`;
  - los productos son hijos de 20801.
- Solo se hace INSERT en REGISTRO; los triggers RECALCULO_* actualizan `CUENTAS.CANTIDAD`. Nunca UPDATE a CANTIDAD.
- Todo en una transacción; las líneas de un DUAL suman MONTO = 0.
- Trabaja SOLO sobre la copia `storage/firebird/STORE_PRUEBAS.FDB`.
- El código actual de salidas está en:
  - `app/Services/Almacen/LineasMovimiento.php`
  - `app/Services/Almacen/RegistrarMovimiento.php`
  - `app/Http/Controllers/AlmacenController.php`

TAREA (en este orden, una a la vez)

1. Investigación en la base (máx. 25 min). Escribe `docs/db/compatibilidad.md` con:
   - a) DDL de la tabla `FBUSERSV4`: columnas de usuario, clave y rol, y qué valores tiene el rol (ADMIN, ALMACEN…). **Pásaselo a Steven y a Victor apenas lo tengas.**
   - b) De dónde salen los tipos de "Detalle Mov." (Merma, etc.) y su cuenta contrapartida (Merma → 593109). Lista los de salida y los de entrada.
   - c) Lista de almacenes/sucursales (probable: `CUENTAS` con `ULINK = '208'`, ej. 20801 Market Campo Verde).
   - d) Valores de TURNO (Mañana = 0, ¿Tarde?, ¿Noche?).
   - e) Si existe una fila con `NOREG = 642952` (el DUAL de la salida del Excel) y qué es.
   - f) Para traslados (`TIPO_SESION = 30`): busca asientos con la línea `Dif. por traslado` y `MONTO <> 0` y deduce la fórmula del monto destino y de la diferencia.
   - g) Un asiento real de ENTRADA con `select * from registro where dual = ?`.
2. Ajusta `LineasMovimiento` y `RegistrarMovimiento` para que una salida genere EXACTAMENTE las 2 líneas de `salidas.xlsx` (ver la tabla 3.1 de `caso.md`). Cada punto se compara con lo que hace hoy el código:
   - DUAL: valor de GENNROREG tomado antes de las líneas;
   - contrapartida según el Detalle Mov.;
   - DETALLE `"{tipo} {glosa} Doc Nº{doc}; {cant} {unidad} {producto};"` y la línea "Stock …" cortada a 64 caracteres;
   - TURNO del formulario;
   - TIPOOPERACION, PU, SUBTOTAL, IGV y NUMOP en NULL;
   - NICK y CODIGO_VENDEDOR = usuario logueado (`auth()->user()->username`).
   
   Haz lo mismo para las entradas, según el asiento real del paso 1g.
3. Ajusta `AlmacenController@store` al contrato `{clase, tipo_mov, glosa, documento, turno, fecha, items[]}` y quita el campo `usuario` escrito a mano.
4. Endpoints de búsqueda:
   - `GET /productos/buscar?q=&almacen=`: `q` separado por `;` → cada parte con `DETALLE CONTAINING` (AND), filtrado por `ULINK = almacen` y `ESPRODUCTO = 1`; responde `[{noreg, link, producto, detalle, pu, stock, unidad}]`;
   - `GET /almacenes` → `[{link, detalle}]`;
   - `GET /movimientos/tipos?clase=` → `[{codigo, detalle, cuenta}]`.
   
   Pásale a Steven las líneas para `routes/web.php`; él las agrega.
5. Verifica en la copia que una salida de prueba genere las mismas columnas que el Excel, con la consulta `select * from registro where dual = ?`.

RESTRICCIONES
- Trabaja solo en la tarea actual; no avances a otras ni toques login, traslados, vistas ni pruebas: son de otros compañeros.
- No modifiques `routes/web.php` ni `config/auth.php` (son de Steven).
- Si falta un dato del negocio, pregúntame; no lo inventes.
- Pide confirmación antes de ejecutar algo que escriba en la base.

RESULTADO
Código funcionando y `docs/db/compatibilidad.md`. Commits pequeños en la rama `bd` y `git push -u origin bd` al terminar cada paso.
