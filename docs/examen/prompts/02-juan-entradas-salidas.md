# Juan — (b) Entradas y salidas desde celular/tablet, compatibles con el sistema anterior (d)

**Inicio:**

```
git pull
git switch -c entradas-salidas origin/master
```

**Adjunta a tu IA:**
- `docs/examen/caso.md`
- `docs/examen/insumos/formSalidas.jpg`
- `docs/examen/insumos/salidas.xlsx`

---

ROL
Eres un programador experto en Laravel 12 (PHP 8.3) y Firebird 3.0 con sistemas legacy.

ARQUITECTURA (decidida por el grupo; respétala)
MVC por capas en Laravel: rutas → controlador delgado → servicio de dominio en PHP puro → Firebird con el query builder. La lógica de las líneas del asiento va en una clase pura (sin base de datos) para poder probarla.

CONTEXTO
- Base Firebird legacy STOREF (trabaja sobre tu copia).
- Nombres reales:
  - `NOREG` es la PK de CUENTAS y REGISTRO;
  - `CUENTAS.LINK` es el código único y `ULINK` el padre;
  - `REGISTRO.ULINK` apunta a `CUENTAS.LINK`;
  - además: `ESPRODUCTO`, `TIPO_SESION`, `TIPOOPERACION` y el generador `GENNROREG`;
  - los productos son hijos de 20801.
- Solo INSERT en REGISTRO; los triggers actualizan el stock. Todo en una transacción; las líneas de un DUAL suman MONTO = 0.
- Ya existe un módulo de almacén que hay que adaptar: `routes/modulos/entradas-salidas.php`, `AlmacenController`, `app/Services/Almacen/RegistrarMovimiento.php`, `LineasMovimiento.php`, `app/Enums/TipoMovimiento.php`, `resources/views/almacen/create.blade.php`.
- Usuario logueado: `auth()->user()->username` (lo hace Steven).

TAREA (un paso a la vez)

1. Dame las consultas para averiguar en la base (yo las ejecuto en FlameRobin y te paso el resultado):
   - de dónde salen los tipos de "Detalle Mov." (Merma y los demás) y su cuenta contrapartida (Merma → 593109), para salidas y para entradas;
   - los valores de TURNO (Mañana = 0…);
   - si existe la fila `NOREG = 642952`;
   - un asiento real de ENTRADA (`select * from registro where dual = ?`).
   
   Guarda lo encontrado en `docs/db/compatibilidad.md`.
2. Adapta `LineasMovimiento` y `RegistrarMovimiento` para que una salida genere EXACTAMENTE las 2 líneas de `salidas.xlsx` (tabla 3.1 de `caso.md`). Cada punto se compara con lo que hace hoy el código:
   - DUAL = un valor de GENNROREG tomado antes de las líneas;
   - contrapartida según el Detalle Mov.;
   - DETALLE `"{tipo} {glosa} Doc Nº{doc}; {cant} {unidad} {producto};"` y la línea "Stock …" cortada a 64 caracteres;
   - TURNO del formulario;
   - TIPOOPERACION, PU, SUBTOTAL, IGV y NUMOP en NULL;
   - NICK y CODIGO_VENDEDOR = usuario logueado.
   
   Haz lo mismo para las entradas, según el asiento real.
3. `AlmacenController`:
   - validación de `{clase: entrada|salida, tipo_mov, glosa, documento, turno, fecha, items[]}`;
   - quita el campo `usuario` escrito a mano;
   - mensajes en español.
4. Vista `almacen/create.blade.php` según `formSalidas.jpg`, responsiva para celular y tablet:
   - Clase, Nº Doc, Fecha, Turno, Detalle Mov. + glosa;
   - producto, Cantidad, Agregar y Eliminar;
   - tabla Código, Movimiento, Cantidad, Producto, PU, Sub_Total, que en celular se ve como tarjetas;
   - Total en Documento;
   - Borrar todo, Registrar y Cancelar.
   
   Para el producto usa por ahora la búsqueda existente (`/almacen/productos`); cuando Victor suba el buscador, cámbialo por `@include('partials.buscador-producto', ['id' => 'salida'])`.
5. Prueba unitaria `tests/Unit/LineasSalidaCompatibleTest.php` que compare tus líneas con los valores de `salidas.xlsx`. Luego registra una salida en tu copia y compárala con `select * from registro where dual = ?`.

RESTRICCIONES
- Solo toca los archivos del módulo de entradas/salidas, `docs/db/**` y tu prueba.
- No toques login, `routes/web.php`, traslados, buscador ni el layout (son de otros compañeros).
- Si falta un dato del negocio, pregúntame; no lo inventes.
- Pide confirmación antes de escribir en la base.
- Trabaja solo en el paso actual.

RESULTADO
Entradas y salidas funcionando en celular y PC, con registros iguales al sistema anterior. Commit y `git push -u origin entradas-salidas` después de cada paso.
