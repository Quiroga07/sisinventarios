<?php

use App\Http\Controllers\AlmacenController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\RegistroController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EstadoController::class, 'index'])->name('estado');
Route::get('/estado', [EstadoController::class, 'json'])->name('estado.json');

Route::get('/cuentas', [CuentaController::class, 'index'])->name('cuentas.index');
Route::get('/cuentas/{cuenta}', [CuentaController::class, 'show'])->whereNumber('cuenta')->name('cuentas.show');

Route::get('/registros', [RegistroController::class, 'index'])->name('registros.index');
Route::get('/registros/{registro}', [RegistroController::class, 'show'])->whereNumber('registro')->name('registros.show');

Route::get('/almacen/nuevo', [AlmacenController::class, 'create'])->name('almacen.create');
Route::get('/almacen/productos', [AlmacenController::class, 'buscar'])->name('almacen.buscar');
Route::post('/almacen', [AlmacenController::class, 'store'])->name('almacen.store');
