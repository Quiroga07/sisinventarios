<?php

/*
| Buscador de productos compartido (cadenas separadas por ";" y selector de almacén). Dueño: Victor.
| Roles: ADMIN y ALMACEN. Ya está dentro del grupo "auth" de routes/web.php.
*/

use App\Http\Controllers\BuscadorController;
use Illuminate\Support\Facades\Route;

Route::get('/almacenes', [BuscadorController::class, 'almacenes'])->name('buscador.almacenes');
Route::get('/productos/buscar', [BuscadorController::class, 'productos'])->name('buscador.productos');
