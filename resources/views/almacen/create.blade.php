@extends('layouts.app')

@section('titulo', 'Salidas y entradas')

@section('contenido')
    @php
        $clase = old('clase', 'salida');
        $items = old('items', []);
    @endphp

    <style>
        .mov-form { display: grid; gap: 1rem; }
        .mov-cabecera { display: grid; gap: .75rem; grid-template-columns: 1fr; }
        .mov-cabecera .campo { display: grid; gap: .25rem; margin: 0; }
        .mov-cabecera input, .mov-cabecera select, .mov-producto input { width: 100%; min-height: 2.75rem; font-size: 1rem; }
        .mov-doc { display: grid; grid-template-columns: 5rem 1fr; gap: .5rem; }
        .mov-clase { display: flex; gap: .5rem; border: 0; padding: 0; margin: 0; }
        .mov-clase label { flex: 1; text-align: center; padding: .6rem; border: 1px solid var(--borde, #444); border-radius: .5rem; cursor: pointer; }
        .mov-clase input { position: absolute; opacity: 0; }
        .mov-clase label:has(input:checked) { background: var(--acento, #3b82f6); color: #fff; border-color: transparent; }
        .mov-producto { display: grid; gap: .5rem; grid-template-columns: 1fr; position: relative; }
        .mov-producto .elegido { padding: .5rem .75rem; border: 1px dashed var(--borde, #444); border-radius: .5rem; min-height: 2.75rem; }
        .mov-agregar { display: grid; grid-template-columns: 1fr auto; gap: .5rem; }
        .mov-total { display: flex; justify-content: flex-end; align-items: baseline; gap: .75rem; font-size: 1.1rem; }
        .mov-total strong { font-variant-numeric: tabular-nums; }
        .mov-acciones { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: .5rem; }
        .mov-acciones .boton { min-height: 3rem; text-align: center; }
        .mov-items input[type=number] { width: 6rem; min-height: 2.5rem; }
        @media (min-width: 720px) {
            .mov-cabecera { grid-template-columns: repeat(4, 1fr); }
            .mov-cabecera .ancho-2 { grid-column: span 2; }
            .mov-producto { grid-template-columns: 2fr 1fr; align-items: end; }
        }
    </style>

    <h1>Salida y entrada de productos</h1>
    <p class="suave">
        Se graba en REGISTRO igual que el sistema de escritorio, a nombre de
        <strong>{{ auth()->user()->username }}</strong>.
    </p>

    <form method="post" action="{{ route('almacen.store') }}" id="form-almacen" class="mov-form" novalidate>
        @csrf

        <fieldset class="mov-clase" aria-label="Clase de movimiento">
            <label><input type="radio" name="clase" value="salida" @checked($clase === 'salida')> Salida</label>
            <label><input type="radio" name="clase" value="entrada" @checked($clase === 'entrada')> Entrada</label>
        </fieldset>

        <div class="mov-cabecera">
            <div class="campo">
                <label for="documento">Nº Doc</label>
                <div class="mov-doc">
                    <input type="text" name="tipo_doc" value="{{ old('tipo_doc', 'Doc') }}" maxlength="4" aria-label="Tipo de documento">
                    <input type="text" id="documento" name="documento" value="{{ old('documento') }}" maxlength="20"
                           inputmode="numeric" autocomplete="off">
                </div>
            </div>
            <label class="campo">Fecha
                <input type="date" name="fecha" value="{{ old('fecha', $hoy) }}" max="{{ $hoy }}" required>
            </label>
            <label class="campo">Turno
                <select name="turno" required>
                    @foreach ($turnos as $turno)
                        <option value="{{ $turno->value }}" @selected((string) old('turno', 0) === (string) $turno->value)>{{ $turno->etiqueta() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="campo">Detalle Mov.
                <select name="tipo_mov" id="tipo_mov" required>
                    @foreach ($motivos as $motivo)
                        <option value="{{ $motivo->value }}" data-clase="{{ $motivo->clase() }}"
                                @selected(old('tipo_mov', 'merma') === $motivo->value)>{{ $motivo->etiqueta() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="campo ancho-2">Glosa
                <input type="text" name="glosa" id="glosa" value="{{ old('glosa') }}" maxlength="100"
                       placeholder="Ej.: POR CONTEO EN PRODUCTOS" autocapitalize="characters">
            </label>
        </div>

        <div class="mov-producto">
            <div class="buscador campo">
                <label for="buscar-producto">Producto</label>
                <input type="search" id="buscar-producto" placeholder="Código de barras o términos con ; (ajinomen;gallina)"
                       autocomplete="off" data-url="{{ route('buscador.productos') }}">
                <ul class="resultados" id="resultados" aria-live="polite"></ul>
                {{-- Buscador compartido (Buscador.jpg): términos separados por ";" y selector de almacén. --}}
                @include('partials.buscador-producto', ['id' => 'salida'])
                <div class="elegido suave" id="elegido">Ningún producto seleccionado.</div>
            </div>
            <div class="campo">
                <label for="cantidad">Cantidad</label>
                <div class="mov-agregar">
                    <input type="number" id="cantidad" min="0.0001" step="any" inputmode="decimal">
                    <button type="button" class="boton" id="agregar">Agregar</button>
                </div>
            </div>
        </div>

        <div class="tabla-scroll">
            <table class="tabla-tarjetas mov-items">
                <thead>
                <tr><th>Código</th><th>Movimiento</th><th class="num">Cantidad</th><th>Producto</th><th class="num">PU</th><th class="num">Sub_Total</th><th></th></tr>
                </thead>
                <tbody id="items">
                @foreach ($items as $i => $item)
                    <tr data-noreg="{{ $item['producto'] ?? '' }}" data-costo="{{ $item['costo'] ?? 0 }}">
                        <td data-titulo="Código">{{ $item['link'] ?? '' }}</td>
                        <td data-titulo="Movimiento" class="movimiento"></td>
                        <td data-titulo="Cantidad" class="num">
                            <input type="number" name="items[{{ $i }}][cantidad]" value="{{ $item['cantidad'] ?? '' }}"
                                   min="0.0001" step="any" inputmode="decimal" required aria-label="Cantidad">
                        </td>
                        <td data-titulo="Producto" class="principal">
                            <input type="hidden" name="items[{{ $i }}][producto]" value="{{ $item['producto'] ?? '' }}">
                            <input type="hidden" name="items[{{ $i }}][detalle]" value="{{ $item['detalle'] ?? '' }}">
                            <input type="hidden" name="items[{{ $i }}][link]" value="{{ $item['link'] ?? '' }}">
                            <input type="hidden" name="items[{{ $i }}][costo]" value="{{ $item['costo'] ?? 0 }}">
                            {{ $item['detalle'] ?? 'Producto '.($item['producto'] ?? '') }}
                        </td>
                        <td data-titulo="PU" class="num pu"></td>
                        <td data-titulo="Sub_Total" class="num subtotal"></td>
                        <td><button type="button" class="quitar boton secundario">Eliminar</button></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="vacio" id="sin-items" @if ($items) hidden @endif>Busca un producto, escribe la cantidad y pulsa Agregar.</div>
        </div>

        <div class="mov-total">Total en Documento <strong id="total">0.00000</strong></div>

        <div class="mov-acciones">
            <button type="button" class="boton secundario" id="borrar-todo">Borrar todo</button>
            <button type="submit" class="boton">Registrar</button>
            <a class="boton secundario" href="{{ url('/') }}">Cancelar</a>
        </div>
    </form>

    <script>
    (() => {
        const form = document.getElementById('form-almacen');
        const buscador = document.getElementById('buscar-producto');
        const resultados = document.getElementById('resultados');
        const elegido = document.getElementById('elegido');
        const cantidad = document.getElementById('cantidad');
        const cuerpo = document.getElementById('items');
        const vacio = document.getElementById('sin-items');
        const motivo = document.getElementById('tipo_mov');
        const glosa = document.getElementById('glosa');
        let contador = cuerpo.rows.length;
        let temporizador = null;
        let ultimaLista = [];
        let actual = null;

        const cinco = n => Number(n || 0).toFixed(5);
        const stock = n => Number(n).toLocaleString('es-PE', { maximumFractionDigits: 4 });

        // Detalle Mov. según la clase: Merma y Salidas para salidas, Sobrantes para entradas.
        function filtrarMotivos() {
            const clase = form.querySelector('input[name=clase]:checked')?.value ?? 'salida';
            let valido = false;
            for (const op of motivo.options) {
                op.hidden = op.disabled = op.dataset.clase !== clase;
                if (!op.hidden && op.selected) valido = true;
            }
            if (!valido) motivo.value = [...motivo.options].find(o => !o.hidden)?.value ?? '';
            recalcular();
        }

        function recalcular() {
            const texto = `${motivo.selectedOptions[0]?.textContent ?? ''} ${glosa.value.trim().toUpperCase()}`;
            let total = 0;
            for (const fila of cuerpo.rows) {
                const cant = Number(fila.querySelector('input[type=number]').value || 0);
                const costo = Number(fila.dataset.costo || 0);
                fila.querySelector('.movimiento').textContent = texto;
                fila.querySelector('.pu').textContent = cinco(costo);
                fila.querySelector('.subtotal').textContent = cinco(cant * costo);
                total += cant * costo;
            }
            document.getElementById('total').textContent = cinco(total);
            vacio.hidden = cuerpo.rows.length > 0;
        }

        function oculto(nombre, valor) {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = nombre; input.value = valor ?? '';
            return input;
        }

        function elegir(p) {
            actual = p;
            elegido.classList.remove('suave');
            elegido.textContent = `${p.codigo ?? ''} ${p.detalle} · ${p.link} · stock ${stock(p.stock)}`;
            resultados.replaceChildren();
            buscador.value = '';
            cantidad.focus();
        }

        function agregar() {
            if (!actual) { buscador.focus(); alert('Primero busca y elige un producto.'); return; }
            const cant = Number(cantidad.value);
            if (!(cant > 0)) { cantidad.focus(); alert('Escribe una cantidad mayor que cero.'); return; }

            const existente = cuerpo.querySelector(`tr[data-noreg="${actual.noreg}"] input[type=number]`);
            if (existente) {
                existente.value = Number(existente.value || 0) + cant;
            } else {
                const i = contador++;
                const fila = cuerpo.insertRow();
                fila.dataset.noreg = actual.noreg;
                fila.dataset.costo = actual.costo;

                const celda = (titulo, clase = '') => { const c = fila.insertCell(); c.dataset.titulo = titulo; c.className = clase; return c; };
                celda('Código').textContent = actual.link;
                celda('Movimiento', 'movimiento');
                const input = document.createElement('input');
                Object.assign(input, { type: 'number', name: `items[${i}][cantidad]`, min: '0.0001', step: 'any', required: true, value: cant });
                input.inputMode = 'decimal';
                input.setAttribute('aria-label', 'Cantidad');
                celda('Cantidad', 'num').append(input);
                celda('Producto', 'principal').append(
                    oculto(`items[${i}][producto]`, actual.noreg),
                    oculto(`items[${i}][detalle]`, actual.detalle),
                    oculto(`items[${i}][link]`, actual.link),
                    oculto(`items[${i}][costo]`, actual.costo),
                    document.createTextNode(`${actual.codigo ?? ''} ${actual.detalle}`),
                );
                celda('PU', 'num pu');
                celda('Sub_Total', 'num subtotal');
                const quitar = document.createElement('button');
                Object.assign(quitar, { type: 'button', className: 'quitar boton secundario', textContent: 'Eliminar' });
                fila.insertCell().append(quitar);
            }

            actual = null;
            elegido.classList.add('suave');
            elegido.textContent = 'Ningún producto seleccionado.';
            cantidad.value = '';
            recalcular();
            buscador.focus();
        }

        async function buscar() {
            const q = buscador.value.trim();
            if (q.length < 2) { resultados.replaceChildren(); ultimaLista = []; return; }

            const respuesta = await fetch(`${buscador.dataset.url}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
            if (!respuesta.ok) return;
            // Buscador compartido: admite términos separados por ";" (ajinomen;gallina).
            ultimaLista = (await respuesta.json()).map(p => ({ ...p, codigo: p.producto, costo: p.pc }));

            resultados.replaceChildren(...ultimaLista.map(p => {
                const li = document.createElement('li');
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.textContent = `${p.detalle} — ${p.codigo ?? ''} · stock ${stock(p.stock)}`;
                boton.addEventListener('click', () => elegir(p));
                li.append(boton);
                return li;
            }));

            if (!ultimaLista.length) {
                const li = document.createElement('li');
                li.className = 'vacio';
                li.textContent = 'Sin resultados';
                resultados.append(li);
            }
        }

        buscador.addEventListener('input', () => { clearTimeout(temporizador); temporizador = setTimeout(buscar, 250); });

        // Lector de código de barras: escribe el código y pulsa Enter.
        buscador.addEventListener('keydown', async e => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            clearTimeout(temporizador);
            await buscar();
            const q = buscador.value.trim();
            const exacto = ultimaLista.filter(p => p.codigo === q);
            if (exacto.length === 1) elegir(exacto[0]);
            else if (ultimaLista.length === 1) elegir(ultimaLista[0]);
        });

        cantidad.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); agregar(); } });
        document.getElementById('agregar').addEventListener('click', agregar);

        cuerpo.addEventListener('click', e => {
            if (e.target.closest('.quitar')) { e.target.closest('tr').remove(); recalcular(); }
        });
        cuerpo.addEventListener('input', recalcular);
        glosa.addEventListener('input', recalcular);
        motivo.addEventListener('change', recalcular);
        form.querySelectorAll('input[name=clase]').forEach(r => r.addEventListener('change', filtrarMotivos));

        document.getElementById('borrar-todo').addEventListener('click', () => {
            if (cuerpo.rows.length && confirm('¿Quitar todos los productos?')) { cuerpo.replaceChildren(); recalcular(); }
        });

        form.addEventListener('submit', e => {
            if (!cuerpo.rows.length) { e.preventDefault(); buscador.focus(); alert('Agrega al menos un producto.'); }
        });

        // Buscador compartido de Victor: dispara "producto-elegido" con detail = {id, producto}.
        document.addEventListener('producto-elegido', e => {
            if (!e.detail || e.detail.id !== 'salida') return;
            const p = e.detail.producto;
            elegir({ noreg: p.noreg, link: p.link, codigo: p.producto, detalle: p.detalle, unidad: p.unidad, stock: p.stock, costo: p.pc });
        });

        filtrarMotivos();
    })();
    </script>
@endsection
