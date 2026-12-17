# ADR-001: Arquitectura MVC por capas en Laravel 12 sobre Firebird legacy

- **Estado:** Aceptada
- **Fecha:** 2026-12-17
- **Grupo:** Grupo A — Caso Market Campo Verde
- **Contexto temporal:** Entrega de examen final (2 h 45 min)

---

## 1. Contexto

El sistema web **SisInventarios** opera sobre la base de datos legacy **Firebird (`STOREF`)** de Market Campo Verde, la cual contiene 108 tablas reales con triggers (`RECALCULO_R_INSERTAR`), generadores (`GENNROREG`) y columnas calculadas (`COMPUTED BY`), por lo que la aplicación convive con el sistema de escritorio existente.

Para esta iteración se deben cubrir cuatro requerimientos principales y un componente transversal:

1. **(a) Autenticación legacy y control de acceso:** reutilizar los usuarios y claves existentes en `FBUSERSV4` sin `bcrypt`, aplicando el cifrado propio documentado en `cifrado.pas`, con roles `ADMIN` (acceso total) y `ALMACEN` (solo ajuste de stock, traslados, entradas/salidas y buscador).
2. **(b) Entradas y salidas desde móvil y tablet:** interfaz responsiva y registro transaccional de movimientos.
3. **(c) Traslados entre almacenes:** asiento contable de tres líneas (`TIPO_SESION = 30`) con bloqueo de filas y suma de montos igual a cero.
4. **(d) Compatibilidad estricta con `REGISTRO`:** las filas insertadas deben coincidir columna por columna con los registros del sistema legacy (`salidas.xlsx` y `traslados.xlsx`).
5. **Buscador compartido:** filtrado por almacén/sucursal y múltiples términos separados por `;` (`AND` en descripción o coincidencia exacta por código).

Además, existe la restricción explícita de **desempeño en hosting compartido/barato** (donde Laravel sin optimizar puede volverse lento) y un plazo de **2 horas y 45 minutos** para entregar el producto funcionando con pruebas automatizadas.

---

## 2. Alternativas evaluadas

| Criterio | MVC puro (controladores gordos) | MVP (Model–View–Presenter) | MVC por capas en Laravel 12 (Elegida) | Microservicios |
|---|---|---|---|---|
| **Adecuación al plazo (2 h 45 min)** | Alta al inicio, se degrada al probar | Baja (requiere reestructurar todo el proyecto base) | **Muy alta** (reutiliza base operativa y 86+ pruebas) | Muy baja (inviable en 2 h 45 min) |
| **Testabilidad sin BD Firebird** | Baja (lógica mezclada con HTTP y SQL) | Alta, pero con mucho código repetitivo en PHP | **Alta** (servicios puros en `app/Services` y `app/Support`) | Media (requiere mocks de red/contratos) |
| **Compatibilidad con login sin `bcrypt`** | Posible, pero rompe contratos de sesión | Requiere adaptar autenticación manual | **Natural** mediante `UserProvider` propio de Laravel | Compleja (duplicar tokens/sesiones) |
| **Costo en hosting barato** | Bajo–medio | Medio | **Bajo** con caché de Laravel + OPcache + CSS plano | Alto (múltiples procesos/contenedores) |
| **Mantenibilidad en equipo (4 personas)** | Baja (conflictos en controladores y rutas) | Media | **Alta** (`routes/modulos/*.php` y servicios aislados) | Baja para un equipo pequeño y una sola BD |

### Resumen de descartes

- **MVC puro:** mezclar reglas contables (`DUAL`, contrapartidas, cálculo de diferencia en traslados, cifrado legacy) dentro de los controladores impide escribir pruebas unitarias rápidas sin levantar Firebird y genera conflictos al trabajar 4 desarrolladores en paralelo.
- **MVP:** no aporta ventajas prácticas sobre Blade + controladores delgados en una aplicación web server-rendered, y obligaría a reescribir módulos ya estables (`Estado`, `Cuentas`, `Registros`, `AjusteStock`) sin tiempo disponible.
- **Microservicios:** existe un único cliente (Market Campo Verde), una sola base de datos Firebird con triggers acoplados en `STOREF` y un equipo de 4 personas. Introducir llamadas HTTP entre servicios añadiría latencia de red, duplicación de configuración Firebird y fallos de transacciones distribuidas donde hoy basta una sola transacción ACID.

---

## 3. Decisión

Se adopta **MVC por capas sobre Laravel 12 (PHP 8.3)**, manteniendo el proyecto base y separando responsabilidades en cuatro capas claras:

```text
Rutas modulares (routes/web.php + routes/modulos/*.php)
  └─▶ Middleware (auth, rol:ADMIN / VerificarRol)
        └─▶ Controladores delgados (validación HTTP y respuesta Blade/JSON)
              └─▶ Capa de Dominio en PHP puro (app/Services, app/Support)
                    └─▶ Acceso a datos Firebird (Query Builder + Models solo lectura)
```

### Cómo resuelve cada punto crítico

1. **Login legacy sin `bcrypt`:** Laravel desacopla el almacenamiento y verificación de credenciales mediante `Illuminate\Contracts\Auth\UserProvider`. Implementando `LegacyUserProvider`, `UsuarioLegacy` (modelo de solo lectura sobre `FBUSERSV4`) y `CifradoLegacy` (port exacto de `cifrado.pas` en PHP puro), se conserva toda la seguridad de sesiones, CSRF y middlewares de Laravel sin exigir `bcrypt` ni tablas nuevas.
2. **Reglas contables puras y testeables:** las clases de cálculo (`LineasMovimiento`, `LineasTraslado`, `TerminosBusqueda`, `CifradoLegacy`) no tocan la base de datos. Esto permite probar en milisegundos con PHPUnit (`Unit`) que los asientos suman cero y coinciden con `salidas.xlsx` y `traslados.xlsx`.
3. **Integridad transaccional en Firebird:** la escritura en `REGISTRO` queda encapsulada en servicios transaccionales (`AjustarStock`, `RegistrarMovimiento`, `RegistrarTraslado`) sobre `FirebirdConnection` (que desactiva el autocommit de `pdo_firebird` durante la transacción y usa `SELECT ... WITH LOCK` + `GEN_ID(GENNROREG, 1)`).
4. **Trabajo paralelo sin colisiones:** las rutas se separaron en `routes/modulos/{login,entradas-salidas,traslados,buscador}.php` y los partials compartidos (`partials/buscador-producto.blade.php`) disparan eventos DOM estándar (`producto-elegido`).

---

## 4. Consecuencias

### Positivas
- Aprovecha al 100 % el código base verificado (`FirebirdConnection`, `FirebirdSchemaGrammar`, `SoloLectura`, pruebas unitarias, funcionales y de integración).
- Permite pruebas en tres niveles: unitarias sin BD (`tests/Unit`), validación HTTP y roles (`tests/Feature`) y escritura real con rollback en copia `STORE_PRUEBAS.FDB` (`tests/Integration`).
- Facilita el despliegue en dispositivos móviles y tablets con CSS plano (`public/css/app.css`) sin procesos Node en producción.

### Compromisos y mitigaciones
- **Acoplamiento controlado al esquema legacy:** los nombres reales de Firebird (`NOREG`, `ULINK`, `TIPO_SESION`, `FBUSERSV4`) se centralizan en modelos de solo lectura, `config/inventario.php` y servicios específicos, evitando dispersarlos por vistas o controladores.
- **Sobrecarga de arranque por petición en hosting económico:** un framework full-stack carga múltiples archivos por solicitud si se deja en modo desarrollo; se mitiga obligatoriamente con la configuración de producción descrita a continuación.

---

## 5. Optimizaciones para hosting barato (producción)

Para eliminar el cuello de botella de disco y arranque de Laravel en servidores compartidos o de bajos recursos:

1. **Autoloader y dependencias mínimas:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
2. **Compilación de cachés de Laravel (evita parsear `.env`, rutas y Blade en cada request):**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. **OPcache habilitado en PHP 8.3** (`opcache.enable=1`, `opcache.validate_timestamps=0` en producción) para mantener el bytecode compilado en memoria RAM.
4. **Drivers ligeros sin servicios externos ni tablas extra:**
   - `SESSION_DRIVER=file` y `CACHE_STORE=file` (sin Redis/Memcached ni escrituras de sesión en Firebird).
   - `QUEUE_CONNECTION=sync`.
   - `APP_DEBUG=false`.
5. **Frontend sin compilación ni runtime JS pesado:** HTML semántico en Blade, JavaScript vanilla mínimo y CSS plano en `public/css/app.css` (sin `npm run build` ni bundlers en el servidor).
