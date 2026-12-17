<?php

use App\Http\Controllers\AjusteStockController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\RegistroController;
use Illuminate\Support\Facades\Route;

// Ingreso: solo para quienes no han iniciado sesión.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// Todo el sistema de inventarios requiere sesión iniciada.
// Cada módulo del examen tiene su propio archivo en routes/modulos/ para que el equipo no choque al hacer merge.
// Roles (requerimiento a): ADMIN entra a todo; ALMACEN solo a ajuste de stock, traslados,
// entradas/salidas y buscador. Lo exclusivo de ADMIN va en el grupo "rol:ADMIN".
Route::middleware(['auth', 'rol:ADMIN,ALMACEN'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // ADMIN y ALMACEN
    require __DIR__.'/modulos/entradas-salidas.php';
    require __DIR__.'/modulos/traslados.php';
    require __DIR__.'/modulos/buscador.php';

    // Solo ADMIN
    Route::middleware('rol:ADMIN')->group(function () {
        Route::get('/', [EstadoController::class, 'index'])->name('estado');
        Route::get('/estado', [EstadoController::class, 'json'])->name('estado.json');

        Route::get('/cuentas', [CuentaController::class, 'index'])->name('cuentas.index');
        Route::get('/cuentas/{cuenta}', [CuentaController::class, 'show'])->whereNumber('cuenta')->name('cuentas.show');

        Route::get('/registros', [RegistroController::class, 'index'])->name('registros.index');
        Route::get('/registros/{registro}', [RegistroController::class, 'show'])->whereNumber('registro')->name('registros.show');
        require __DIR__.'/modulos/control-registros.php';
    });

    // ADMIN y ALMACEN
    Route::get('/ajuste-stock', [AjusteStockController::class, 'index'])->name('ajuste.index');
    Route::get('/ajuste-stock/productos', [AjusteStockController::class, 'productos'])->name('ajuste.productos');
    Route::post('/ajuste-stock', [AjusteStockController::class, 'store'])->name('ajuste.store');
});
