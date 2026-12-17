@extends('layouts.app')
@use('App\Services\ControlRegistros')
@use('App\Support\Formato')
@use('Illuminate\Support\Carbon')

@section('titulo', 'Control de registros')

@section('contenido')
    <h1>Control de registros e integridad de asientos</h1>
    <p class="suave">Audita cada asiento en <code>REGISTRO</code> agrupado por <code>DUAL</code> para verificar que la suma de montos sea cero y revisar quién registró cada movimiento.</p>

    <form class="filtros" method="get" action="{{ route('registros.control') }}">
        <label>Desde <input type="date" name="desde" value="{{ $desde }}"></label>
        <label>Hasta <input type="date" name="hasta" value="{{ $hasta }}"></label>
        <label>Usuario (NICK) <input type="search" name="nick" value="{{ $nick }}" placeholder="SYSDBA, ALMACEN..." maxlength="32"></label>
        <label>Operación
            <select name="sesion">
                <option value="">Todas</option>
                <option value="3" @selected($sesion === 3)>Almacén (incluye traslados)</option>
                <option value="30" @selected($sesion === 30)>Solo Traslados (30)</option>
                <option value="2" @selected($sesion === 2)>Venta</option>
                <option value="1" @selected($sesion === 1)>Caja</option>
                <option value="0" @selected($sesion === 0)>Sistema</option>
                <option value="4" @selected($sesion === 4)>Servicios inicial</option>
                <option value="5" @selected($sesion === 5)>Liquidación</option>
                <option value="7" @selected($sesion === 7)>Carga inicial</option>
            </select>
        </label>
        <label style="flex: 0 1 auto; flex-direction: row; align-items: center; gap: .4rem; min-height: 2.5rem;">
            <input type="checkbox" name="solo_descuadrados" value="1" @checked($soloDescuadrados) style="min-height: auto;">
            Solo descuadrados
        </label>
        <button class="boton" type="submit">Verificar</button>
    </form>

    <div class="panel" style="margin-bottom: 1rem;">
        <dl class="datos">
            <div><dt>Asientos revisados</dt><dd>{{ $resumen['total'] }}</dd></div>
            <div><dt>Cuadrados (= 0)</dt><dd>{{ $resumen['cuadrados'] }}</dd></div>
            <div><dt>Descuadrados</dt><dd @class(['negativo' => $resumen['descuadrados'] > 0])>{{ $resumen['descuadrados'] }}</dd></div>
            <div><dt>Líneas verificadas</dt><dd>{{ $resumen['total_lineas'] }}</dd></div>
            <div>
                <dt>Integridad</dt>
                <dd>
                    @if ($resumen['integro'])
                        <span class="etiqueta ok">Íntegro</span>
                    @else
                        <span class="etiqueta err">Con descuadres</span>
                    @endif
                </dd>
            </div>
        </dl>
    </div>

    @if ($asientos === [])
        <div class="panel vacio">
            {{ $soloDescuadrados ? 'No se encontraron asientos descuadrados con estos filtros.' : 'No hay asientos para los filtros seleccionados.' }}
        </div>
    @else
        <div class="tabla-scroll">
            <table class="tabla-tarjetas">
                <thead>
                <tr>
                    <th>DUAL</th>
                    <th>Fecha</th>
                    <th>Usuario</th>
                    <th>Operación</th>
                    <th class="num">Líneas</th>
                    <th class="num">Suma MONTO</th>
                    <th>Estado</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($asientos as $asiento)
                    <tr>
                        <td class="principal">
                            <a href="{{ route('registros.show', $asiento['primer_noreg']) }}">{{ $asiento['dual'] }}</a>
                        </td>
                        <td data-titulo="Fecha">
                            {{ $asiento['fecha'] ? Carbon::parse($asiento['fecha'])->format('d/m/Y') : '—' }}
                        </td>
                        <td data-titulo="Usuario">{{ $asiento['nick'] ?: '—' }}</td>
                        <td data-titulo="Operación">{{ ControlRegistros::etiquetaSesion($asiento['tipo_sesion']) ?: '—' }}</td>
                        <td data-titulo="Líneas" class="num">{{ $asiento['lineas'] }}</td>
                        <td data-titulo="Suma MONTO" @class(['num', 'negativo' => ! $asiento['cuadrado']])>
                            {{ Formato::numero($asiento['suma_monto']) }}
                        </td>
                        <td data-titulo="Estado">
                            @if ($asiento['cuadrado'])
                                <span class="etiqueta ok">Cuadrado</span>
                            @else
                                <span class="etiqueta err">Descuadrado</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @if (count($asientos) === ControlRegistros::LIMITE)
            <p class="suave">Mostrando los últimos {{ ControlRegistros::LIMITE }} asientos. Acota las fechas o el usuario para ver un rango específico.</p>
        @endif
    @endif
@endsection
