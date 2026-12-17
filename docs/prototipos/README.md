# Prototipos — diseño general (Gilmer)

Boceto del diseño general responsivo del sistema (mobile first). Usa el CSS real (`public/css/app.css`): lo que se ve aquí es lo que se ve en la app.

| Archivo | Qué muestra |
|---|---|
| `diseno-general.html` | Boceto navegable: ábrelo en el navegador y achica la ventana. `diseno-general.html#menu` lo abre con el menú desplegado. |
| `diseno-celular.png` | Celular (375 px): menú cerrado y menú hamburguesa abierto. |
| `diseno-pc.png` | PC (1280 px): menú horizontal y tabla normal. |
| `traslados-celular.png` | Pantalla de traslados (`/traslados/nuevo`) en celular: origen y destino uno debajo del otro. |
| `traslados-pc.png` | Pantalla de traslados en PC: origen y destino en dos columnas, como `formTraslados.jpg`. |

## Decisiones de diseño

- **Mobile first:** los estilos base son para celular; las reglas con `min-width` agregan la versión para tablet y PC.
  - Desde 641 px, las tablas dejan de mostrarse como tarjetas.
  - Desde 960 px, el menú es horizontal y desaparece la hamburguesa.
- **Menú hamburguesa** en celular y tablet: es un botón accesible con `aria-expanded`, y la tecla Escape lo cierra.
- **Para el dedo:** todo lo que se toca mide al menos 44 px de alto.
  - Los campos usan letra de 16 px para que iOS no haga zoom.
  - En celular, los botones de `.acciones` ocupan todo el ancho.
- **Colores profesionales:** barra azul marino (`#0f172a`) con botones en azul (`#1d4ed8`), y verde, rojo y ámbar para éxito, error y aviso.
  - Tiene modo oscuro automático (`prefers-color-scheme`).
  - Se corrigieron los colores fijos del ajuste de stock, que no se veían bien en modo oscuro.
- **Menú por rol** (requerimiento a):
  - Todos ven Ajuste de stock, Entradas/Salidas y Traslados.
  - Cuentas, Registro y Estado solo aparecen si `auth()->user()->rol === 'ADMIN'`.
  - Traslados usa `url('/traslados/nuevo')` y no `route()`: así el menú no rompe las páginas de quienes todavía no tienen esa ruta.
- Las clases que ya usan las vistas se mantienen (`.panel`, `.boton`, `.campo`, `.tabla-tarjetas`, `.acciones`, etc.), así las pantallas de los demás heredan el diseño sin cambios.
