<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Services\Almacen\LineasTraslado;
use App\Services\Almacen\RegistrarTraslado;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Traslados entre almacenes (requerimiento c). Controlador delgado: valida y delega en RegistrarTraslado.
 * La pantalla se carga una vez y el traslado se envía por JSON: 201 {dual, message} o 422 {errors}.
 */
class TrasladoController extends Controller
{
    public function create(): View
    {
        $cuentaStock = config('inventario.ajuste.cuenta_stock');

        // Nombre del almacén (cuenta de stock). Si la base no responde, la pantalla igual se muestra.
        $almacen = rescue(fn () => Cuenta::query()->where('LINK', $cuentaStock)->value('DETALLE'), null, false);

        return view('traslados.create', [
            'almacen' => trim((string) $almacen) ?: "Cuenta {$cuentaStock}",
            'hoy' => Carbon::today()->toDateString(),
        ]);
    }

    public function store(Request $request, RegistrarTraslado $registrar): JsonResponse
    {
        $datos = $request->validate([
            'origen' => ['required', 'integer', 'min:1'],
            'destino' => ['required', 'integer', 'min:1', 'different:origen'],
            'cantidad_origen' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999'],
            'cantidad_destino' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999'],
            'fecha' => ['required', 'date_format:Y-m-d'],
        ], [
            'origen.required' => 'Elige el producto origen.',
            'destino.required' => 'Elige el producto destino.',
            'destino.different' => 'El producto destino debe ser distinto del producto origen.',
            'cantidad_origen.required' => 'Ingresa la cantidad origen.',
            'cantidad_origen.gt' => 'La cantidad origen debe ser mayor que 0.',
            'cantidad_destino.required' => 'Ingresa la cantidad destino.',
            'cantidad_destino.gt' => 'La cantidad destino debe ser mayor que 0.',
            'cantidad_origen.decimal' => 'La cantidad admite hasta 4 decimales.',
            'cantidad_destino.decimal' => 'La cantidad admite hasta 4 decimales.',
            'fecha.required' => 'Ingresa la fecha del traslado.',
            'fecha.date_format' => 'La fecha no es válida.',
        ]);

        try {
            $resultado = $registrar->ejecutar(
                (int) $datos['origen'],
                (int) $datos['destino'],
                (string) $datos['cantidad_origen'],
                (string) $datos['cantidad_destino'],
                $request->user()->username,
                Carbon::createFromFormat('Y-m-d', $datos['fecha'])->startOfDay(),
            );
        } catch (QueryException $e) {
            if (preg_match('/lock conflict|deadlock|update conflicts/i', $e->getMessage())) {
                return response()->json([
                    'message' => 'Otro usuario está modificando uno de los productos. Vuelve a intentarlo.',
                ], 409);
            }

            throw $e;
        }

        return response()->json($resultado + [
            'message' => sprintf(
                'Traslado registrado (DUAL %d): stock origen %s, stock destino %s.',
                $resultado['dual'],
                LineasTraslado::cantidadTexto($resultado['stock_origen']),
                LineasTraslado::cantidadTexto($resultado['stock_destino']),
            ),
            // /registros es solo de ADMIN: a ALMACEN no se le ofrece el enlace (daría 403).
            'url' => $request->user()?->esAdmin() ? route('registros.show', $resultado['dual']) : null,
        ], 201);
    }
}
