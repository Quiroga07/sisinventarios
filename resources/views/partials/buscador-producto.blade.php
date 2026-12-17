@php
    $buscadorId = $id ?? 'producto';
    $mostrarBoton = $mostrarBoton ?? true;
    $textoBoton = $textoBoton ?? 'Buscar Producto';
@endphp

@once
<style>
    .bp-modal[hidden] { display: none; }
    .bp-modal {
        position: fixed;
        inset: 0;
        z-index: 60;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: .75rem;
        background: rgba(15, 23, 42, .55);
    }
    .bp-dialogo {
        width: 100%;
        max-width: 48rem;
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        gap: .75rem;
        background: var(--panel, #fff);
        color: var(--texto, #0f172a);
        border: 1px solid var(--borde, #e2e8f0);
        border-radius: .65rem;
        padding: 1rem;
        box-shadow: 0 20px 40px rgba(0, 0, 0, .25);
    }
    .bp-cabecera {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        border-bottom: 1px solid var(--borde, #e2e8f0);
        padding-bottom: .5rem;
    }
    .bp-cabecera h2 { margin: 0; font-size: 1.05rem; }
    .bp-cerrar {
        background: transparent;
        border: 1px solid var(--borde, #e2e8f0);
        color: var(--texto, #0f172a);
        border-radius: .4rem;
        min-width: 2.25rem;
        min-height: 2.25rem;
        font-size: 1.2rem;
        line-height: 1;
        cursor: pointer;
    }
    .bp-almacen {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
    }
    .bp-almacen label { font-size: .85rem; color: var(--suave, #64748b); font-weight: 600; }
    .bp-almacen select,
    .bp-barra-busqueda input {
        flex: 1 1 14rem;
        min-width: 0;
        min-height: 2.6rem;
        padding: .5rem .65rem;
        font: inherit;
        border: 1px solid var(--borde, #e2e8f0);
        border-radius: .4rem;
        background: var(--panel, #fff);
        color: var(--texto, #0f172a);
    }
    .bp-tabla-wrap {
        flex: 1 1 auto;
        min-height: 13rem;
        max-height: 45vh;
        overflow: auto;
        border: 1px solid var(--borde, #e2e8f0);
        border-radius: .5rem;
    }
    .bp-tabla { width: 100%; border-collapse: collapse; }
    .bp-tabla th { position: sticky; top: 0; background: var(--panel, #fff); z-index: 1; }
    .bp-tabla tbody tr { cursor: pointer; }
    .bp-tabla tbody tr:hover { background: var(--fondo, #f8fafc); }
    .bp-tabla tbody tr.seleccionada {
        background: color-mix(in srgb, var(--primario, #1d4ed8) 18%, transparent);
        font-weight: 600;
    }
    .bp-barra-busqueda {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
    }
    .bp-estado { font-size: .85rem; color: var(--suave, #64748b); min-height: 1.2rem; }
    .bp-pie {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: .5rem;
        border-top: 1px solid var(--borde, #e2e8f0);
        padding-top: .65rem;
    }
    .bp-pie .boton[disabled] { opacity: .5; cursor: not-allowed; }
    @media (max-width: 640px) {
        .bp-dialogo { padding: .75rem; max-height: 95vh; }
        .bp-pie { justify-content: stretch; }
        .bp-pie .boton { flex: 1 1 auto; }
    }
</style>
@endonce

@if ($mostrarBoton)
    <button type="button" class="boton secundario bp-abrir" data-buscador-abrir="{{ $buscadorId }}">
        {{ $textoBoton }}
    </button>
@endif

<div
    id="buscador-modal-{{ $buscadorId }}"
    class="bp-modal"
    data-buscador-id="{{ $buscadorId }}"
    data-url-almacenes="{{ route('buscador.almacenes') }}"
    data-url-productos="{{ route('buscador.productos') }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="buscador-titulo-{{ $buscadorId }}"
    hidden
>
    <div class="bp-dialogo">
        <div class="bp-cabecera">
            <h2 id="buscador-titulo-{{ $buscadorId }}">Busca Producto</h2>
            <button type="button" class="bp-cerrar" data-bp-cerrar aria-label="Cerrar">&times;</button>
        </div>

        <div class="bp-almacen">
            <label for="bp-almacen-{{ $buscadorId }}">Almacén/Sucursal</label>
            <select id="bp-almacen-{{ $buscadorId }}" data-bp-almacen>
                <option value="20801">20801 Market Campo Verde</option>
            </select>
        </div>

        <div class="bp-tabla-wrap">
            <table class="bp-tabla">
                <thead>
                    <tr>
                        <th>DESCRIPCIÓN</th>
                        <th class="num">PU</th>
                        <th class="num">STOCK</th>
                        <th>UNIDAD</th>
                    </tr>
                </thead>
                <tbody data-bp-tbody>
                    <tr>
                        <td colspan="4" class="vacio">Escribe uno o más términos separados por ";" y presiona Buscar.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="bp-barra-busqueda">
            <button type="button" class="boton" data-bp-buscar>Buscar</button>
            <input
                type="text"
                data-bp-input
                placeholder="Ej: ajinomen;Gallina o código de barras"
                autocomplete="off"
            >
        </div>

        <div class="bp-estado" data-bp-estado aria-live="polite"></div>

        <div class="bp-pie">
            <button type="button" class="boton secundario" data-bp-limpiar>Limpiar</button>
            <button type="button" class="boton" data-bp-aceptar disabled>Aceptar</button>
            <button type="button" class="boton secundario" data-bp-cerrar>Cancelar</button>
        </div>
    </div>
</div>

@once
<script>
(() => {
    if (window.BuscadorProducto) return;

    let almacenesCache = null;

    function inicializarModal(modal) {
        if (modal.dataset.bpInicializado === '1') return;
        modal.dataset.bpInicializado = '1';

        const modalId = modal.dataset.buscadorId;
        const urlAlmacenes = modal.dataset.urlAlmacenes;
        const urlProductos = modal.dataset.urlProductos;
        const selectAlmacen = modal.querySelector('[data-bp-almacen]');
        const input = modal.querySelector('[data-bp-input]');
        const tbody = modal.querySelector('[data-bp-tbody]');
        const estado = modal.querySelector('[data-bp-estado]');
        const btnBuscar = modal.querySelector('[data-bp-buscar]');
        const btnLimpiar = modal.querySelector('[data-bp-limpiar]');
        const btnAceptar = modal.querySelector('[data-bp-aceptar]');
        const btnsCerrar = modal.querySelectorAll('[data-bp-cerrar]');

        let resultados = [];
        let seleccionado = null;

        function formatoNumero(valor, decimales) {
            const num = Number(valor ?? 0);
            if (!Number.isFinite(num)) return '';
            return decimales === null
                ? String(Number(num.toFixed(4)))
                : num.toFixed(decimales);
        }

        function renderMensaje(texto) {
            tbody.innerHTML = '';
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 4;
            td.className = 'vacio';
            td.textContent = texto;
            tr.appendChild(td);
            tbody.appendChild(tr);
        }

        function seleccionarFila(tr, item) {
            tbody.querySelectorAll('tr.seleccionada').forEach((fila) => fila.classList.remove('seleccionada'));
            tr.classList.add('seleccionada');
            seleccionado = item;
            btnAceptar.disabled = false;
        }

        function aceptarSeleccion() {
            if (!seleccionado) return;
            document.dispatchEvent(new CustomEvent('producto-elegido', {
                detail: { id: modalId, producto: seleccionado },
            }));
            cerrar();
        }

        function renderResultados(lista) {
            resultados = lista;
            seleccionado = null;
            btnAceptar.disabled = true;

            if (!lista.length) {
                renderMensaje('No se encontraron productos para esa búsqueda.');
                return;
            }

            tbody.innerHTML = '';
            lista.forEach((item) => {
                const tr = document.createElement('tr');
                tr.tabIndex = 0;

                const tdDet = document.createElement('td');
                tdDet.textContent = item.detalle ?? '';

                const tdPu = document.createElement('td');
                tdPu.className = 'num';
                tdPu.textContent = formatoNumero(item.pu, 2);

                const tdStock = document.createElement('td');
                tdStock.className = 'num';
                tdStock.textContent = formatoNumero(item.stock, null);

                const tdUni = document.createElement('td');
                tdUni.textContent = item.unidad ?? '';

                tr.append(tdDet, tdPu, tdStock, tdUni);

                tr.addEventListener('click', () => seleccionarFila(tr, item));
                tr.addEventListener('dblclick', () => {
                    seleccionarFila(tr, item);
                    aceptarSeleccion();
                });
                tr.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        seleccionarFila(tr, item);
                        aceptarSeleccion();
                    }
                });

                tbody.appendChild(tr);
            });
        }

        async function cargarAlmacenes() {
            if (almacenesCache) {
                poblarAlmacenes(almacenesCache);
                return;
            }
            try {
                const resp = await fetch(urlAlmacenes, { headers: { 'Accept': 'application/json' } });
                if (!resp.ok) return;
                const datos = await resp.json();
                if (Array.isArray(datos) && datos.length) {
                    almacenesCache = datos;
                    poblarAlmacenes(datos);
                }
            } catch (_) {
                // Mantiene la opción por defecto si falla la carga.
            }
        }

        function poblarAlmacenes(lista) {
            const actual = selectAlmacen.value;
            selectAlmacen.innerHTML = '';
            lista.forEach((alm) => {
                const opt = document.createElement('option');
                opt.value = alm.link;
                opt.textContent = `${alm.link} ${alm.detalle}`.trim();
                selectAlmacen.appendChild(opt);
            });
            if (actual && [...selectAlmacen.options].some((o) => o.value === actual)) {
                selectAlmacen.value = actual;
            }
        }

        async function buscar() {
            const q = input.value.trim();
            if (!q) {
                estado.textContent = 'Ingresa un texto o código para buscar.';
                renderResultados([]);
                input.focus();
                return;
            }

            estado.textContent = 'Buscando...';
            btnBuscar.disabled = true;

            try {
                const params = new URLSearchParams({ q, almacen: selectAlmacen.value });
                const resp = await fetch(`${urlProductos}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!resp.ok) {
                    estado.textContent = resp.status === 419
                        ? 'La sesión expiró. Recarga la página.'
                        : 'No se pudo completar la búsqueda.';
                    return;
                }
                const datos = await resp.json();
                renderResultados(Array.isArray(datos) ? datos : []);
                estado.textContent = `${resultados.length} resultado(s).`;
            } catch (_) {
                estado.textContent = 'Error de conexión al buscar productos.';
            } finally {
                btnBuscar.disabled = false;
            }
        }

        function limpiar() {
            input.value = '';
            resultados = [];
            seleccionado = null;
            btnAceptar.disabled = true;
            estado.textContent = '';
            renderMensaje('Escribe uno o más términos separados por ";" y presiona Buscar.');
            input.focus();
        }

        function abrir() {
            modal.hidden = false;
            cargarAlmacenes();
            setTimeout(() => input.focus(), 20);
        }

        function cerrar() {
            modal.hidden = true;
        }

        btnBuscar.addEventListener('click', buscar);
        btnLimpiar.addEventListener('click', limpiar);
        btnAceptar.addEventListener('click', aceptarSeleccion);
        btnsCerrar.forEach((b) => b.addEventListener('click', cerrar));

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                buscar();
            }
        });

        selectAlmacen.addEventListener('change', () => {
            if (input.value.trim()) buscar();
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) cerrar();
        });

        modal._bpAbrir = abrir;
        modal._bpCerrar = cerrar;
    }

    function obtenerModal(id) {
        const modal = document.getElementById(`buscador-modal-${id}`);
        if (modal) inicializarModal(modal);
        return modal;
    }

    document.querySelectorAll('.bp-modal').forEach(inicializarModal);

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-buscador-abrir]');
        if (!trigger) return;
        e.preventDefault();
        const modal = obtenerModal(trigger.dataset.buscadorAbrir);
        if (modal && modal._bpAbrir) modal._bpAbrir();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('.bp-modal:not([hidden])').forEach((m) => {
            if (m._bpCerrar) m._bpCerrar();
        });
    });

    window.BuscadorProducto = {
        abrir(id) {
            const modal = obtenerModal(id);
            if (modal && modal._bpAbrir) modal._bpAbrir();
        },
        cerrar(id) {
            const modal = obtenerModal(id);
            if (modal && modal._bpCerrar) modal._bpCerrar();
        },
    };
})();
</script>
@endonce
