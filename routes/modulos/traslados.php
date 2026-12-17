<?php

/*
| Módulo Traslados entre almacenes (requerimiento c). Dueño: Gilmer.
| Roles: ADMIN y ALMACEN. Ya está dentro del grupo "auth" de routes/web.php.
*/

use App\Http\Controllers\TrasladoController;
use Illuminate\Support\Facades\Route;

Route::get('/traslados/nuevo', [TrasladoController::class, 'create'])->name('traslados.create');
Route::post('/traslados', [TrasladoController::class, 'store'])->name('traslados.store');
