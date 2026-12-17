# Victor — Buscador compartido + documento de arquitectura + pruebas + entrega

**Inicio:**

```
git pull
git switch -c buscador-pruebas origin/master
```

**Adjunta a tu IA:**
- `docs/examen/caso.md`
- `docs/examen/insumos/Buscador.jpg`
- `docs/examen/insumos/cifrado.pas`

---

ROL
Eres un programador y QA experto en Laravel 12 (PHP 8.3), PHPUnit y Firebird 3.0.

ARQUITECTURA (decidida por el grupo; respétala)
MVC por capas en Laravel: rutas → controlador delgado → servicio de dominio en PHP puro → Firebird con el query builder. Vistas Blade con CSS plano.

CONTEXTO
- Base Firebird legacy STOREF (trabaja sobre tu copia).
- Nombres reales:
  - `CUENTAS.NOREG` es la PK;
  - `LINK` es el código único y `ULINK` el padre (el almacén "20801 Market Campo Verde" es padre de sus productos);
  - columnas `ESPRODUCTO`, `DETALLE`, `PRODUCTO`, `UNIDAD`, `PC`, `PV` y `CANTIDAD` (stock).
- Ya existe una búsqueda simple en `app/Models/Cuenta.php` (`scopeBuscar`, usa `CONTAINING`).
- Pruebas: `php artisan test`, suites Unit, Feature e Integration (ver `tests/TestCase.php`). Hoy pasan 57 Unit y 29 Feature.
- Tus compañeros hacen: login + roles (Steven), entradas/salidas (Juan) y traslados (Gilmer).

TAREA (un paso a la vez)

1. Buscador (máx. 40 min; Juan y Gilmer lo esperan):
   - `BuscadorController` + rutas en `routes/modulos/buscador.php`:
     - `GET /almacenes` → `[{link, detalle}]` (dame la consulta para confirmar cómo se identifican los almacenes; probable: hijos de 208 en CUENTAS);
     - `GET /productos/buscar?q=ajinomen;gallina&almacen=20801` → `[{noreg, link, producto, detalle, pu, pc, stock, unidad}]` (máx. 50); `q` se parte por `;` y TODAS las partes deben estar en DETALLE (`CONTAINING`, AND) o una parte coincide exacta con PRODUCTO; filtra por `ULINK = almacen` y `ESPRODUCTO = 1`;
   - la parte que separa por `;` va en una clase pura `app/Support/TerminosBusqueda.php`, para probarla;
   - vista `resources/views/partials/buscador-producto.blade.php`: modal según `Buscador.jpg`, responsivo, con selector Almacén/Sucursal, caja Buscar, tabla DESCRIPCIÓN, PU, STOCK, UNIDAD, y botones Aceptar y Cancelar;
   - se usa con `@include('partials.buscador-producto', ['id' => 'origen'])`; al aceptar dispara `document.dispatchEvent(new CustomEvent('producto-elegido', {detail: {id, producto}}))`;
   - commit y push apenas funcione, y avisa al grupo.
2. `docs/arquitectura.md` (formato ADR, máx. 15 min):
   - compara MVC, MVP, por capas y microservicios para este caso (hosting barato, login legacy sin bcrypt, 4 requerimientos, 2 h 45);
   - decisión: MVC por capas en Laravel (ver `caso.md`, sección 2);
   - consecuencias y optimizaciones para hosting barato: `composer install --no-dev --optimize-autoloader`, `php artisan config:cache route:cache view:cache`, OPcache.
3. Pruebas:
   - Unit: `TerminosBusqueda`;
   - Unit: `CifradoLegacy` cuando Steven lo suba (tabla completa de `cifrado.pas`, ida y vuelta, caracteres no mapeados);
   - Feature: ALMACEN recibe 403 en `/cuentas` y `/registros` y 200 en `/ajuste-stock`, `/almacen/nuevo` y `/traslados/nuevo`; ADMIN entra a todo; un invitado va a `/login`;
   - Integration: el buscador con `;` encuentra "Ajinomen Gallina 50g".
   
   Revisa y completa las pruebas de Juan (`LineasSalidaCompatibleTest`) y Gilmer (`LineasTrasladoTest`) contra los Excel.
4. Entrega (10:40):
   - `docs/pruebas.md` con la tabla de casos y el resultado de `php artisan test`;
   - actualiza `README.md` con cómo instalar, los usuarios de prueba por rol y los módulos nuevos.

RESTRICCIONES
- Solo toca los archivos del buscador, `tests/**`, `docs/arquitectura.md`, `docs/pruebas.md` y `README.md`.
- Si una prueba falla por un error real en código de otro, avísale al dueño; no lo cambies tú.
- Las pruebas nunca usan la base original.
- Trabaja solo en el paso actual.

RESULTADO
Buscador funcionando, documento de arquitectura y pruebas pasando. Commit y `git push -u origin buscador-pruebas` después de cada paso.
