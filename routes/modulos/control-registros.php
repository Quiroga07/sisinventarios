<?php

/*
| Control de registros e integridad de asientos por DUAL.
| Rol exclusivo: ADMIN (cargado dentro del grupo rol:ADMIN en routes/web.php).
*/

use App\Http\Controllers\ControlRegistroController;
use Illuminate\Support\Facades\Route;

Route::get('/control-registros', [ControlRegistroController::class, 'index'])->name('registros.control');
