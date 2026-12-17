<?php

namespace App\Http\Controllers;

use App\Services\ControlRegistros;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla de control e integridad de asientos contables en REGISTRO (agrupados por DUAL).
 */
class ControlRegistroController extends Controller
{
    public function index(Request $request, ControlRegistros $control): View
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'nick' => ['nullable', 'string', 'max:32'],
            'sesion' => ['nullable', 'integer', 'min:0', 'max:99'],
            'solo_descuadrados' => ['nullable', 'boolean'],
        ], [
            'desde.date_format' => 'La fecha inicial no es válida.',
            'hasta.date_format' => 'La fecha final no es válida.',
            'hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
            'nick.max' => 'El usuario no debe superar los 32 caracteres.',
            'sesion.integer' => 'El tipo de sesión no es válido.',
        ]);

        $desde = $filtros['desde'] ?? null;
        $hasta = $filtros['hasta'] ?? null;
        $nick = $filtros['nick'] ?? null;
        $sesion = isset($filtros['sesion']) ? (int) $filtros['sesion'] : null;
        $soloDescuadrados = $request->boolean('solo_descuadrados');

        if (! $desde && ! $hasta && ! $nick) {
            $desde = now()->subDays(ControlRegistros::DIAS_POR_DEFECTO)->toDateString();
        }

        $resultado = $control->consultar([
            'desde' => $desde,
            'hasta' => $hasta,
            'nick' => $nick,
            'sesion' => $sesion,
            'solo_descuadrados' => $soloDescuadrados,
        ]);

        return view('registros.control', [
            'asientos' => $resultado['asientos'],
            'resumen' => $resultado['resumen'],
            'desde' => $desde,
            'hasta' => $hasta,
            'nick' => $nick ?? '',
            'sesion' => $sesion,
            'soloDescuadrados' => $soloDescuadrados,
        ]);
    }
}
