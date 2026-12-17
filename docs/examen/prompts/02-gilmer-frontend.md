# Prompt para Gilmer — Frontend responsivo (celular y tablet)

**Antes de empezar, en tu carpeta del repo:**

```
git fetch origin
git switch -c frontend origin/backend
```

**Adjunta a tu IA:**
- `docs/examen/caso.md` (sobre todo la sección 4, el contrato)
- `docs/examen/insumos/formSalidas.jpg`
- `docs/examen/insumos/formTraslados.jpg`
- `docs/examen/insumos/Buscador.jpg`

---

ROL
Eres un desarrollador frontend experto en Laravel Blade, CSS responsivo y JavaScript sin frameworks.

CONTEXTO
Sistema de inventarios web en Laravel 12 (MVC) para el cliente Market Campo Verde, que lo usará desde **celular y tablet**.
- Vistas Blade en `resources/views/` y CSS plano en `public/css/app.css` (sin Vite ni compilación).
- Las vistas actuales son muy básicas; hay que hacerlas profesionales.
- El backend lo hacen otros compañeros. Tú consumes estos endpoints (ya acordados; NO los cambies):
  - `GET /almacenes` → `[{link, detalle}]`
  - `GET /productos/buscar?q=ajinomen;gallina&almacen=20801` → `[{noreg, link, producto, detalle, pu, stock, unidad}]`
  - `GET /movimientos/tipos?clase=salida|entrada` → `[{codigo, detalle, cuenta}]`
  - `POST /almacen` (form) con `{clase, tipo_mov, glosa, documento, turno, fecha, items[i][producto], items[i][cantidad]}`
  - `POST /traslados` (JSON) con `{origen, cantidad_origen, destino, cantidad_destino, fecha}` → `201 {dual, message}` / `422 {errors}`
  - Envía siempre los headers `Accept: application/json` y `X-CSRF-TOKEN`.
- Roles: `auth()->user()->rol`. ADMIN ve todo; ALMACEN solo ve Ajuste de stock, Traslados y Entradas/Salidas.

TAREA (una a la vez)

1. Haz un boceto rápido (puede ser imagen o HTML) de cada pantalla y guárdalo en `docs/prototipos/`.
2. Layout `layouts/app.blade.php`, mobile first:
   - menú hamburguesa en celular;
   - menú según el rol;
   - botones grandes para tocar con el dedo;
   - colores profesionales.
3. Login `auth/login.blade.php`: usuario y clave del sistema anterior, con mensajes de error claros.
4. Componente reutilizable `partials/buscador-producto.blade.php` (modal), según `Buscador.jpg`:
   - selector de Almacén/Sucursal;
   - caja de búsqueda que acepta `;` (ejemplo "ajinomen;gallina");
   - tabla DESCRIPCIÓN, PU, STOCK, UNIDAD;
   - botones Aceptar y Cancelar;
   - al aceptar, devuelve el producto elegido.
5. `almacen/create.blade.php` (Entradas/Salidas), según `formSalidas.jpg`:
   - campos Clase (Entrada/Salida), Nº Doc, Fecha, Turno (Mañana/Tarde/Noche) y Detalle Mov. (de `/movimientos/tipos`) + glosa;
   - producto con el buscador, Cantidad, y botones Agregar y Eliminar;
   - tabla Código, Movimiento, Cantidad, Producto, PU, Sub_Total;
   - Total en Documento;
   - botones Borrar todo, Registrar y Cancelar;
   - en celular, la tabla se muestra como tarjetas.
6. `traslados/create.blade.php`, según `formTraslados.jpg`:
   - Almacén y producto de origen (con el buscador), Cantidad origen + unidad;
   - Almacén y producto de destino, Cantidad destino;
   - Fecha;
   - botones Trasladar y Cerrar;
   - mensaje de éxito con el DUAL.
7. Revisa en el navegador con ancho de 375 px (celular) y 768 px (tablet).

RESTRICCIONES
- Solo toca `resources/views/**`, `public/css/**` y `docs/prototipos/**`.
- No toques controladores, rutas ni pruebas: son de otros compañeros.
- Si un endpoint aún no existe, usa datos de ejemplo en JS; no inventes otros campos.
- Trabaja solo en la tarea actual; no avances a otras.

RESULTADO
Vistas funcionando y responsivas. Commits pequeños en la rama `frontend` y `git push -u origin frontend` después de cada pantalla.
