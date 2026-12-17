<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('titulo', 'Inicio') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php
    // Requerimiento (a): ADMIN ve todo; ALMACEN solo ajuste, entradas/salidas y traslados. El rol lo carga Steven.
    $esAdmin = auth()->user()?->rol === 'ADMIN';
@endphp
<header class="barra" id="barra">
    <div class="contenido">
        <a class="marca" href="{{ $esAdmin ? route('estado') : route('ajuste.index') }}">{{ config('app.name') }}</a>

        <button type="button" class="menu-boton" id="menu-boton" aria-controls="menu" aria-expanded="false" aria-label="Abrir menú">
            <span class="menu-icono" aria-hidden="true"></span>
        </button>

        <div class="menu" id="menu">
            <nav aria-label="Principal">
                <a href="{{ route('ajuste.index') }}" @class(['activo' => request()->routeIs('ajuste.*')])>Ajuste de stock</a>
                <a href="{{ route('almacen.create') }}" @class(['activo' => request()->routeIs('almacen.*')])>Entradas/Salidas</a>
                {{-- url() y no route(): la ruta traslados.create todavía no existe en master. --}}
                <a href="{{ url('/traslados/nuevo') }}" @class(['activo' => request()->is('traslados*')])>Traslados</a>
                @if ($esAdmin)
                    <a href="{{ route('cuentas.index') }}" @class(['activo' => request()->routeIs('cuentas.*')])>Cuentas</a>
                    <a href="{{ route('registros.index') }}" @class(['activo' => request()->routeIs('registros.index', 'registros.show')])>Registro</a>
                    <a href="{{ route('registros.control') }}" @class(['activo' => request()->routeIs('registros.control')])>Control</a>
                    <a href="{{ route('estado') }}" @class(['activo' => request()->routeIs('estado')])>Estado</a>
                @endif
            </nav>
            @auth
                <div class="sesion">
                    <span class="usuario">
                        {{ auth()->user()->username }}
                        @if (auth()->user()->rol)
                            <span class="rol">{{ auth()->user()->rol }}</span>
                        @endif
                    </span>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Salir</button>
                    </form>
                </div>
            @endauth
        </div>
    </div>
</header>

<main class="contenido">
    @if (session('exito'))
        <div class="panel exito" role="status">{{ session('exito') }}</div>
    @endif

    @if ($errors->any())
        <div class="panel errores">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('contenido')
</main>

<script>
    // Menú hamburguesa (celular y tablet): abre y cierra el menú; Escape lo cierra.
    (() => {
        const barra = document.getElementById('barra');
        const boton = document.getElementById('menu-boton');
        const alternar = abrir => {
            barra.classList.toggle('abierto', abrir);
            boton.setAttribute('aria-expanded', abrir);
            boton.setAttribute('aria-label', abrir ? 'Cerrar menú' : 'Abrir menú');
        };
        boton.addEventListener('click', () => alternar(!barra.classList.contains('abierto')));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') alternar(false); });
    })();
</script>
</body>
</html>
