# Prompt para Victor — Pruebas unitarias y cifrado legacy

**Antes de empezar, en tu carpeta del repo:**

```
git fetch origin
git switch -c tests origin/backend
```

**Adjunta a tu IA:**
- `docs/examen/caso.md`
- `docs/examen/insumos/cifrado.pas`
- `docs/examen/insumos/salidas.xlsx`
- `docs/examen/insumos/traslados.xlsx`
- la carpeta `tests/` actual como referencia de estilo

---

ROL
Eres un ingeniero de QA experto en PHPUnit 11 y Laravel 12 (PHP 8.3), con pruebas sobre bases Firebird legacy.

CONTEXTO
Sistema de inventarios web (Laravel 12, MVC por capas) sobre Firebird legacy.
- Pruebas con `php artisan test` y suites Unit, Feature e Integration (ver `phpunit.xml` y `tests/TestCase.php`).
- Las de integración solo corren sobre la copia `storage/firebird/STORE_PRUEBAS.FDB` y revierten todo al terminar.
- Hoy pasan 57 Unit y 29 Feature.
- Lo que hay que probar:
  - (a) el login con usuarios de la tabla FBUSERSV4, cuya clave se cifra con el algoritmo propio de `cifrado.pas` (sustitución carácter por carácter, NO bcrypt), y los roles ADMIN (todo) y ALMACEN (solo `/ajuste-stock*`, `/traslados*`, `/almacen*`, `/productos/buscar`, `/almacenes` y `/movimientos/tipos`);
  - (b) las salidas y entradas;
  - (c) los traslados;
  - (d) que los registros sean IGUALES a los de `salidas.xlsx` y `traslados.xlsx` (ver las tablas 3.1 y 3.2 de `caso.md`).

TAREA (una a la vez)

1. Con pruebas primero, porta `cifrado.pas` a `app/Support/CifradoLegacy.php` con `public static function encriptar(string): string` y `desencriptar(string): string`:
   - los caracteres fuera de la tabla quedan iguales;
   - prueba la tabla completa ('0' → 'M', 'A' → '?', 'z' → 'm'…), ida y vuelta, cadena vacía y caracteres no mapeados.
   
   **Sube esto primero (máx. 30 min): Steven lo necesita para el login.**
2. Unit de compatibilidad con los Excel:
   - `tests/Unit/LineasSalidaCompatibleTest` (2 líneas de `salidas.xlsx`): DUAL, ULINK, DETALLE (la línea "Stock…" cortada a 64), CANTIDAD/MONTO con signo, TURNO, NULL en TIPOOPERACION/PU/SUBTOTAL/IGV;
   - `tests/Unit/LineasTrasladoTest` (3 líneas de `traslados.xlsx`): TIPO_SESION 30, DUAL = primer NOREG, textos "TRASLADO A/DE" y "Dif. por traslado…", suma de MONTO = 0.
   
   Escríbelas con los valores esperados del Excel. Ajusta los nombres de métodos cuando Juan (`LineasMovimiento`) y Steven (`LineasTraslado`) suban su código.
3. Feature:
   - un ALMACEN recibe 403 en `/cuentas` y `/registros`, y 200 en `/ajuste-stock`, `/traslados/nuevo` y `/almacen/nuevo`;
   - un ADMIN entra a todo;
   - un invitado va a `/login`;
   - validaciones de `POST /traslados` y `POST /almacen` (vacíos, cantidad ≤ 0, mismo producto en origen y destino).
4. Integration (sobre la copia):
   - login con un usuario real de FBUSERSV4;
   - una salida y un traslado escriben las columnas del Excel y el DUAL suma 0;
   - si falla la segunda línea, rollback total.
5. Escribe `docs/pruebas.md` con la tabla de casos, cómo correrlos y el resultado de `php artisan test` (captura o texto).

RESTRICCIONES
- Solo toca `tests/**`, `app/Support/CifradoLegacy.php` y `docs/pruebas.md`.
- No cambies código de producción de otros; si una prueba falla por un error real, avísale al dueño del archivo.
- Las pruebas nunca usan la base original.
- Trabaja solo en la tarea actual; no avances a otras.

RESULTADO
Pruebas pasando y `docs/pruebas.md`. Commits pequeños en la rama `tests` y `git push -u origin tests` al terminar cada paso.
