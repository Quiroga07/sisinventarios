<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="barra">
    <div class="contenido">
        <a class="marca" href="{{ route('estado') }}">{{ config('app.name') }}</a>
        <nav>
            <a href="{{ route('cuentas.index') }}" @class(['activo' => request()->routeIs('cuentas.*')])>Cuentas</a>
            <a href="{{ route('registros.index') }}" @class(['activo' => request()->routeIs('registros.*')])>Registro</a>
            <a href="{{ route('almacen.create') }}" @class(['activo' => request()->routeIs('almacen.*')])>Almacén</a>
            <a href="{{ route('estado') }}" @class(['activo' => request()->routeIs('estado')])>Estado</a>
        </nav>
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
</body>
</html>
