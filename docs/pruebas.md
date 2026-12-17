# Reporte y Matriz de Pruebas — SisInventarios

- **Fecha de ejecución:** 2026-12-17
- **Entorno verificado:** PHP 8.3.36 (x64, `pdo_firebird` habilitado), Laravel 12, PHPUnit 11.5, Firebird (`storage/firebird/STORE_PRUEBAS.FDB`).
- **Comando ejecutado:** `php artisan test`

## 1. Resumen de resultados

| Suite | Archivos | Pruebas ejecutadas | Aserciones | Omitidas | Fallos | Estado |
|---|---:|---:|---:|---:|---:|---|
| **Unit** (`tests/Unit`) | 17 | 114 | 651 | 0 | 0 | PASS |
| **Feature** (`tests/Feature`) | 9 | 49 | 251 | 0 | 0 | PASS |
| **Integration** (`tests/Integration`) | 9 | 50 | 216 | 0 | 0 | PASS |
| **Total** | **35** | **213** | **1118** | **0** | **0** | **PASS** |

---

## 2. Casos de prueba por requerimiento y módulo

### Requerimiento (a): Login legacy (`FBUSERSV4` + `cifrado.pas`) y roles (`ADMIN` / `ALMACEN`)

| Archivo | Suite | Casos cubiertos | Estado |
|---|---|---|---|
| `tests/Unit/CifradoLegacyTest.php` | Unit | Mapeo completo de los 79 caracteres (`'0'..'~'`) verificado directamente contra `docs/examen/insumos/cifrado.pas`, inversa exacta, cadena vacía, distinción de mayúsculas y caracteres fuera de tabla sin alterar. | PASS |
| `tests/Unit/UsuarioLegacyTest.php` | Unit | Modelo de solo lectura sobre `FBUSERSV4`, identificador `NICK`, `username`, mapeo de `CATEGORIA` a rol (`ADMIN`/`ALMACEN`), sin `remember_token`. | PASS |
| `tests/Feature/LoginTest.php` | Feature | Pantalla `/login`, redirección sin sesión, 401 en JSON sin sesión, validación de campos y tamaño máximo de usuario. | PASS |
| `tests/Feature/RolesTest.php` | Feature | `ADMIN` accede a todo; `ALMACEN` entra a `/ajuste-stock`, `/almacen/nuevo`, `/traslados/nuevo`, `/productos/buscar` y recibe `403` en `/cuentas`, `/registros`, `/estado`; otras categorías (`VENDEDOR`) reciben `403` en todo; invitado redirige a `/login`. | PASS |
| `tests/Integration/LoginTest.php` | Integration | Login real contra `FBUSERSV4` en `STORE_PRUEBAS.FDB`, usuario insensible a mayúsculas/espacios, clave sensible a mayúsculas, bloqueo tras intentos fallidos, cierre de sesión y verificación de estructura/claves reales. | PASS |

### Requerimientos (b) y (d): Entradas y salidas compatibles con `salidas.xlsx`

| Archivo | Suite | Casos cubiertos | Estado |
|---|---|---|---|
| `tests/Unit/LineasSalidaCompatibleTest.php` | Unit | Comparación exacta campo a campo con `salidas.xlsx` (Merma → `593109`, corte a 64 caracteres, `DUAL` previo, `TIPO_SESION = 3`, nulos exactos) y asientos reales (`7939`, `44942`), orden de contrapartidas y suma `MONTO = 0`. | PASS |
| `tests/Unit/LineasMovimientoTest.php` | Unit | Construcción de líneas base de salida/sobrante, recorte de textos, decimales y cuadre a cero. | PASS |
| `tests/Feature/AlmacenValidacionTest.php` | Feature | Pantalla `/almacen/nuevo`, validación de clase/motivo/glosa/documento/turno/fecha/items, usuario desde sesión y búsqueda `/almacen/productos`. | PASS |
| `tests/Integration/AlmacenEscrituraTest.php` | Integration | Escritura real en `REGISTRO` de entradas y salidas, actualización de `CUENTAS.CANTIDAD` vía triggers, respeto de configuración de stock negativo, agrupación de contrapartidas y flujo HTTP completo. | PASS |

### Requerimientos (c) y (d): Traslados entre almacenes compatibles con `traslados.xlsx`

| Archivo | Suite | Casos cubiertos | Estado |
|---|---|---|---|
| `tests/Unit/LineasTrasladoTest.php` | Unit | Comparación exacta de las 3 líneas con `traslados.xlsx` (`TIPO_SESION = 30`, `DUAL = primer NOREG`, `TRASLADO A`, `TRASLADO DE`, `Dif. por traslado de productos ...`), ajuste de diferencia cuando varían costo/cantidad, exclusión de columnas `COMPUTED BY` y suma `MONTO = 0`. | PASS |
| `tests/Feature/TrasladoValidacionTest.php` | Feature | Pantalla `/traslados/nuevo` con modal compartido, autenticación obligatoria, validación (`422` en campos vacíos, mismo origen/destino, decimales, fecha) y delegación al servicio con usuario de sesión (`201`). | PASS |
| `tests/Integration/TrasladoEscrituraTest.php` | Integration | Traslado real en `STORE_PRUEBAS.FDB`: descuenta origen, aumenta destino, inserta 3 líneas con `TIPO_SESION = 30` y suma 0; endpoint `POST /traslados`; rechaza mismo producto y stock insuficiente sin grabar. | PASS |

### Buscador compartido (`;` y selector de almacén)

| Archivo | Suite | Casos cubiertos | Estado |
|---|---|---|---|
| `tests/Unit/TerminosBusquedaTest.php` | Unit | División de términos por `;`, limpieza de espacios, descarte de segmentos vacíos y control de longitud máxima (`18` caracteres) para `CUENTAS.PRODUCTO`. | PASS |
| `tests/Feature/BuscadorValidacionTest.php` | Feature | Sesión requerida en `/almacenes` y `/productos/buscar` (`401`), consulta vacía devuelve `[]`, validación de largo máximo (`422`) y renderizado múltiple del partial `partials.buscador-producto`. | PASS |
| `tests/Integration/BuscadorTest.php` | Integration | `/almacenes` devuelve `20801 Market Campo Verde`; `/productos/buscar?q=ajinomen;gallina&almacen=20801` encuentra `Ajinomen Gallina 50g` exigiendo `AND`; búsqueda exacta por código de barras `7754487002875`. | PASS |

### Ajuste de stock, consultas e infraestructura Firebird

| Archivo | Suite | Casos cubiertos | Estado |
|---|---|---|---|
| `tests/Unit/AjustarStockTest.php` | Unit | Cálculo de diferencia (sobrante/salida/sin cambio) y cuadre contra cuenta `3707`. | PASS |
| `tests/Unit/ControlRegistrosTest.php` | Unit | Cuadre de suma `MONTO` con tolerancia decimal, normalización de filas Firebird, resumen íntegro/descuadrado y etiqueta `Traslado`. | PASS |
| `tests/Unit/CuentaModeloTest.php` | Unit | Mapeo de `CUENTAS`, relaciones `LINK`/`ULINK`, `scopeBuscar`, `scopeTipo`, `esProducto`, `stockBajo` y bloqueo de escritura `SoloLectura`. | PASS |
| `tests/Unit/RegistroModeloTest.php` | Unit | Mapeo de `REGISTRO`, relaciones y filtros combinados (`entreFechas`, `tipoSesion` con puntos de venta). | PASS |
| `tests/Unit/EstadoBaseDatosTest.php` | Unit | Reporte de estado conectado y manejo de error de conexión. | PASS |
| `tests/Unit/FirebirdConfiguracionTest.php` | Unit | Conexión por defecto `firebird`, driver `pdo_firebird` cargado, protección de base en pruebas y armado de DSN. | PASS |
| `tests/Unit/FirebirdConnectorTest.php` | Unit | Conexión por host/puerto y modo embebido cuando `DB_HOST` está vacío. | PASS |
| `tests/Unit/FirebirdGramaticaTest.php` | Unit | Sintaxis `FIRST`/`SKIP`, comillas dobles y bindings seguros. | PASS |
| `tests/Unit/FirebirdSchemaGrammarTest.php` | Unit | Generadores/triggers para autoincremento, defaults, longitud de identificadores (31 chars) y `RETURNING`. | PASS |
| `tests/Unit/FormatoTest.php` | Unit | Formateo de `NUMERIC` de Firebird y cantidades sin ceros sobrantes. | PASS |
| `tests/Unit/TipoSesionTest.php` | Unit | Etiquetas de `TIPO_SESION` simples y con punto de venta. | PASS |
| `tests/Feature/AjusteStockValidacionTest.php` | Feature | Pantalla, sesión, búsqueda y validación de `POST /ajuste-stock`. | PASS |
| `tests/Feature/ControlRegistroTest.php` | Feature | Pantalla `/control-registros` para `ADMIN`, bloqueo `403` para `ALMACEN`/`VENDEDOR`, redirección sin sesión y validación de filtros. | PASS |
| `tests/Feature/EstadoControllerTest.php` | Feature | Vista `/` y JSON `/estado` (`200` conectado, `503` desconectado ocultando error en producción). | PASS |
| `tests/Feature/ValidacionFiltrosTest.php` | Feature | Validación de filtros de fechas, documento y parámetros numéricos en `/cuentas` y `/registros`. | PASS |
| `tests/Integration/AjusteStockEscrituraTest.php` | Integration | Ajuste real de salida/sobrante contra `STORE_PRUEBAS.FDB`, rechazo sin diferencia o fuera de `20801` y rollback completo. | PASS |
| `tests/Integration/ControlRegistrosTest.php` | Integration | Auditoría real de asiento por `DUAL` en `STORE_PRUEBAS.FDB`, exclusión en filtro `solo_descuadrados`, vista `/control-registros` y pie de cuadre en `/registros/{NOREG}`. | PASS |
| `tests/Integration/CuentasRegistroTest.php` | Integration | Lectura UTF-8 real desde WIN1252, listados, búsquedas, fichas, relaciones y 404 en `CUENTAS` y `REGISTRO`. | PASS |
| `tests/Integration/FirebirdConexionRealTest.php` | Integration | Consulta `RDB$DATABASE`, tablas de usuario, `FIRST`/`SKIP` y `EstadoBaseDatos`. | PASS |
| `tests/Integration/FirebirdTransaccionesTest.php` | Integration | Verificación de `beginTransaction`, `rollBack` real (sin autocommit), `commit` y savepoints anidados. | PASS |

---

## 3. Reglas de ejecución y seguridad

```bash
php artisan test                          # Todas las suites (Unit, Feature e Integration)
php artisan test --testsuite=Unit         # Solo lógica pura (sin conexión a Firebird)
php artisan test --testsuite=Feature      # Validaciones HTTP, vistas, middlewares y roles
php artisan test --testsuite=Integration  # Lectura/escritura real contra copia *PRUEBAS*
```

- **Nunca se toca la base productiva:** `tests/TestCase.php` redirige la conexión `firebird` a `DB_DATABASE_PRUEBAS` o a `storage/firebird/STORE_PRUEBAS.FDB`.
- **Aislamiento de escrituras:** todas las pruebas de escritura (`AjusteStockEscrituraTest`, `AlmacenEscrituraTest`, `TrasladoEscrituraTest`, `ControlRegistrosTest`, `FirebirdTransaccionesTest`) verifican que el nombre del archivo `.FDB` contenga `PRUEBAS` y revierten cada transacción en `tearDown()`.
