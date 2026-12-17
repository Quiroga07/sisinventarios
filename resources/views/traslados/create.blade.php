@extends('layouts.app')

@section('titulo', 'Traslados')

@section('contenido')
    <h1>Traslado entre almacenes</h1>
    <p class="suave">Elige el producto de origen y el de destino, escribe las cantidades y pulsa <strong>Trasladar</strong>.</p>

    <div class="panel" id="mensaje" role="status" aria-live="polite" hidden></div>

    {{-- Búsqueda de productos:
         - con el buscador compartido de Victor (partials.buscador-producto + rutas buscador.*): botón
           "Buscar Producto" con selector de almacén y términos separados por ";", y la búsqueda rápida usa /productos/buscar;
         - sin él (rama sin merge): la búsqueda rápida usa /ajuste-stock/productos.
         En los dos casos, al elegir se dispara/escucha el evento "producto-elegido". --}}
    @php
        $hayBuscador = Route::has('buscador.productos') && view()->exists('partials.buscador-producto');
    @endphp
    <form id="traslado" class="traslado" novalidate
          data-buscar="{{ $hayBuscador ? route('buscador.productos') : route('ajuste.productos') }}"
          data-registrar="{{ route('traslados.store') }}" data-almacen="{{ $almacen }}">
        <div class="traslado-lados">
            @foreach (['origen' => 'Origen', 'destino' => 'Destino'] as $lado => $titulo)
                <fieldset class="panel lado" data-lado="{{ $lado }}">
                    <legend>{{ $titulo }}</legend>

                    <div class="dato">
                        <span class="suave">Almacén {{ strtolower($titulo) }}</span>
                        <strong id="almacen-{{ $lado }}">{{ $almacen }}</strong>
                    </div>

                    <div class="buscador">
                        <label class="campo">Buscar producto {{ strtolower($titulo) }}
                            <input type="search" id="buscar-{{ $lado }}" maxlength="100" autocomplete="off"
                                   placeholder="{{ $hayBuscador ? 'Código o texto; separado por ;' : 'Código o descripción' }}" enterkeyhint="search">
                        </label>
                        <ul class="resultados" id="resultados-{{ $lado }}"></ul>
                        @if ($hayBuscador)
                            @include('partials.buscador-producto', ['id' => $lado])
                        @endif
                    </div>

                    <dl class="elegido" id="elegido-{{ $lado }}" hidden>
                        <div><dt>Cuenta {{ strtolower($titulo) }}</dt><dd data-campo="producto"></dd></div>
                        <div><dt>Producto {{ strtolower($titulo) }}</dt><dd data-campo="detalle"></dd></div>
                        <div><dt>Stock actual</dt><dd data-campo="cantidad"></dd></div>
                    </dl>
                    <p class="suave sin-elegir" id="sin-elegir-{{ $lado }}">Ningún producto elegido.</p>

                    <label class="campo">Cantidad {{ strtolower($titulo) }}
                        <span class="con-unidad">
                            <input type="number" id="cantidad-{{ $lado }}" name="cantidad_{{ $lado }}"
                                   min="0" step="any" inputmode="decimal" required>
                            <span class="unidad" id="unidad-{{ $lado }}">—</span>
                        </span>
                    </label>
                </fieldset>
            @endforeach
        </div>

        <label class="campo fecha">Fecha
            <input type="date" id="fecha" name="fecha" value="{{ $hoy }}" required>
        </label>

        <div class="acciones">
            <button class="boton" type="submit" id="trasladar" disabled>Trasladar</button>
            <a class="boton secundario" href="{{ route('ajuste.index') }}">Cerrar</a>
        </div>
    </form>

    <script>
        (() => {
            const form = document.getElementById('traslado');
            const mensaje = document.getElementById('mensaje');
            const boton = document.getElementById('trasladar');
            const token = document.querySelector('meta[name="csrf-token"]').content;
            const formato = n => Number(n).toLocaleString('es-PE', { maximumFractionDigits: 4 });
            const elegidos = { origen: null, destino: null };
            let destinoEditado = false;

            const $ = id => document.getElementById(id);

            function avisar(texto, tipo, url) {
                mensaje.className = `panel ${tipo}`;
                mensaje.replaceChildren();
                if (Array.isArray(texto)) {
                    texto.forEach(t => { const div = document.createElement('div'); div.textContent = t; mensaje.append(div); });
                } else {
                    mensaje.append(texto);
                }
                if (url) {
                    const a = document.createElement('a');
                    a.href = url; a.textContent = 'Ver registro';
                    mensaje.append(' ', a);
                }
                mensaje.hidden = false;
                mensaje.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            function actualizarBoton() {
                const listo = elegidos.origen && elegidos.destino
                    && Number($('cantidad-origen').value) > 0 && Number($('cantidad-destino').value) > 0 && $('fecha').value;
                boton.disabled = !listo;
            }

            // producto: {noreg, producto|link, detalle, unidad, cantidad|stock}
            function elegir(lado, producto) {
                if (lado === 'destino' && elegidos.origen && elegidos.origen.noreg === producto.noreg
                    || lado === 'origen' && elegidos.destino && elegidos.destino.noreg === producto.noreg) {
                    avisar('El producto destino debe ser distinto del producto origen.', 'errores');
                    return;
                }
                const datos = {
                    noreg: producto.noreg,
                    producto: producto.producto || producto.link || '',
                    detalle: producto.detalle || '',
                    unidad: producto.unidad || '',
                    cantidad: producto.cantidad ?? producto.stock ?? 0,
                };
                elegidos[lado] = datos;
                const caja = $(`elegido-${lado}`);
                caja.querySelector('[data-campo="producto"]').textContent = datos.producto;
                caja.querySelector('[data-campo="detalle"]').textContent = datos.detalle;
                caja.querySelector('[data-campo="cantidad"]').textContent = `${formato(datos.cantidad)} ${datos.unidad}`.trim();
                caja.hidden = false;
                $(`sin-elegir-${lado}`).hidden = true;
                $(`unidad-${lado}`).textContent = datos.unidad || '—';
                $(`resultados-${lado}`).replaceChildren();
                $(`buscar-${lado}`).value = '';
                mensaje.hidden = true;
                actualizarBoton();
                $(`cantidad-${lado}`).focus();
            }

            // La búsqueda rápida busca en el almacén por defecto.
            function elegirRapido(lado, producto) {
                $(`almacen-${lado}`).textContent = form.dataset.almacen;
                elegir(lado, producto);
            }

            function pintar(lado, productos) {
                const lista = $(`resultados-${lado}`);
                lista.replaceChildren();
                if (!productos.length) {
                    const li = document.createElement('li');
                    li.className = 'vacio'; li.textContent = 'Sin resultados.';
                    lista.append(li);
                    return;
                }
                productos.forEach(p => {
                    const li = document.createElement('li');
                    const b = document.createElement('button');
                    b.type = 'button';
                    const titulo = document.createElement('strong');
                    titulo.textContent = p.detalle;
                    const sub = document.createElement('span');
                    sub.className = 'suave';
                    sub.textContent = `${p.producto || p.link || ''} · stock ${formato(p.cantidad ?? p.stock ?? 0)} ${p.unidad || ''}`;
                    b.append(titulo, document.createElement('br'), sub);
                    b.addEventListener('click', () => elegirRapido(lado, p));
                    li.append(b);
                    lista.append(li);
                });
            }

            async function buscar(lado) {
                const q = $(`buscar-${lado}`).value.trim();
                if (q.length < 2) { $(`resultados-${lado}`).replaceChildren(); return; }
                try {
                    const r = await fetch(`${form.dataset.buscar}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                    if (r.status === 401 || r.status === 419) { avisar('Tu sesión expiró. Recarga la página e ingresa de nuevo.', 'errores'); return; }
                    if (!r.ok) throw new Error();
                    const productos = await r.json();
                    // Con un solo resultado (lector de código de barras) se elige directo.
                    productos.length === 1 ? elegirRapido(lado, productos[0]) : pintar(lado, productos);
                } catch {
                    avisar('No se pudo buscar productos. Revisa la conexión.', 'errores');
                }
            }

            ['origen', 'destino'].forEach(lado => {
                const entrada = $(`buscar-${lado}`);
                let espera;
                entrada.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(() => buscar(lado), 300); });
                entrada.addEventListener('keydown', e => {
                    if (e.key === 'Enter') { e.preventDefault(); clearTimeout(espera); buscar(lado); }
                });
                $(`cantidad-${lado}`).addEventListener('input', actualizarBoton);
            });

            // Como en el sistema anterior, la cantidad destino copia la origen hasta que la cambies a mano.
            $('cantidad-origen').addEventListener('input', () => {
                if (!destinoEditado) $('cantidad-destino').value = $('cantidad-origen').value;
                actualizarBoton();
            });
            $('cantidad-destino').addEventListener('input', () => { destinoEditado = true; });
            $('fecha').addEventListener('input', actualizarBoton);

            // Buscador compartido de Victor: dispara "producto-elegido" con detail = {id, producto}.
            // Además muestra el almacén elegido en su selector (traslado entre almacenes distintos).
            document.addEventListener('producto-elegido', e => {
                const lado = e.detail && e.detail.id;
                if (!['origen', 'destino'].includes(lado)) return;
                const selector = document.getElementById(`bp-almacen-${lado}`);
                const opcion = selector && selector.selectedOptions[0];
                if (opcion) $(`almacen-${lado}`).textContent = opcion.textContent.replace(/^\S+\s+/, '') || opcion.textContent;
                elegir(lado, e.detail.producto);
            });

            form.addEventListener('submit', async e => {
                e.preventDefault();
                if (boton.disabled) return;
                boton.disabled = true;
                boton.textContent = 'Trasladando…';
                try {
                    const r = await fetch(form.dataset.registrar, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                        body: JSON.stringify({
                            origen: elegidos.origen.noreg,
                            destino: elegidos.destino.noreg,
                            cantidad_origen: $('cantidad-origen').value,
                            cantidad_destino: $('cantidad-destino').value,
                            fecha: $('fecha').value,
                        }),
                    });
                    const datos = await r.json().catch(() => ({}));

                    if (r.status === 201) {
                        avisar(datos.message, 'exito', datos.url);
                        elegidos.origen.cantidad = datos.stock_origen;
                        elegidos.destino.cantidad = datos.stock_destino;
                        ['origen', 'destino'].forEach(lado => {
                            $(`elegido-${lado}`).querySelector('[data-campo="cantidad"]').textContent =
                                `${formato(elegidos[lado].cantidad)} ${elegidos[lado].unidad}`.trim();
                            $(`cantidad-${lado}`).value = '';
                        });
                        destinoEditado = false;
                    } else if (r.status === 422) {
                        avisar(Object.values(datos.errors || {}).flat().length ? Object.values(datos.errors).flat() : (datos.message || 'Revisa los datos.'), 'errores');
                    } else if (r.status === 419 || r.status === 401) {
                        avisar('Tu sesión expiró. Recarga la página e ingresa de nuevo.', 'errores');
                    } else {
                        avisar(datos.message || 'No se pudo registrar el traslado.', 'errores');
                    }
                } catch {
                    avisar('No se pudo conectar con el servidor.', 'errores');
                } finally {
                    boton.textContent = 'Trasladar';
                    actualizarBoton();
                }
            });
        })();
    </script>
@endsection
