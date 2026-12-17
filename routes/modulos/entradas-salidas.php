<?php

/*
| Módulo Entradas y Salidas (requerimiento b). Dueño: Juan.
| Roles: ADMIN y ALMACEN. Ya está dentro del grupo "auth" de routes/web.php.
*/

use App\Http\Controllers\AlmacenController;
use Illuminate\Support\Facades\Route;

Route::get('/almacen/nuevo', [AlmacenController::class, 'create'])->name('almacen.create');
Route::get('/almacen/productos', [AlmacenController::class, 'buscar'])->name('almacen.buscar');
Route::post('/almacen', [AlmacenController::class, 'store'])->name('almacen.store');
