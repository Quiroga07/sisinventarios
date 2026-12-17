<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Support\TerminosBusqueda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoints JSON compartidos para el buscador de productos por almacén y términos separados por ";".
 */
class BuscadorController extends Controller
{
    public const CUENTA_ALMACENES = '208';

    public function almacenes(): JsonResponse
    {
        $almacenes = Cuenta::query()
            ->select(['LINK', 'DETALLE'])
            ->where('ULINK', self::CUENTA_ALMACENES)
            ->orderBy('LINK')
            ->get()
            ->map(fn (Cuenta $c) => [
                'link' => trim((string) $c->LINK),
                'detalle' => trim((string) $c->DETALLE),
            ]);

        return response()->json($almacenes);
    }

    public function productos(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'almacen' => ['nullable', 'string', 'max:32'],
        ], [
            'q.max' => 'El texto de búsqueda no debe superar los 150 caracteres.',
            'almacen.max' => 'El código de almacén no es válido.',
        ]);

        $terminos = TerminosBusqueda::dividir($datos['q'] ?? null);

        if ($terminos === []) {
            return response()->json([]);
        }

        $almacen = trim((string) ($datos['almacen'] ?? '')) ?: (string) config('inventario.ajuste.cuenta_stock', '20801');
        $codigos = array_values(array_filter($terminos, fn (string $t) => TerminosBusqueda::cabeEnProducto($t)));

        $productos = Cuenta::query()
            ->select(['NOREG', 'LINK', 'PRODUCTO', 'DETALLE', 'PU', 'PC', 'CANTIDAD', 'UNIDAD'])
            ->where('ULINK', $almacen)
            ->where('ESPRODUCTO', Cuenta::TIPO_PRODUCTO)
            ->where(function (Builder $q) use ($terminos, $codigos) {
                $q->where(function (Builder $andQuery) use ($terminos) {
                    foreach ($terminos as $termino) {
                        $andQuery->whereRaw('"DETALLE" CONTAINING ?', [$termino]);
                    }
                });

                if ($codigos !== []) {
                    $q->orWhereIn('PRODUCTO', $codigos);
                }
            })
            ->orderBy('DETALLE')
            ->limit(50)
            ->get()
            ->map(fn (Cuenta $c) => [
                'noreg' => (int) $c->NOREG,
                'link' => trim((string) $c->LINK),
                'producto' => trim((string) ($c->PRODUCTO ?: $c->LINK)),
                'detalle' => trim((string) $c->DETALLE),
                'pu' => (float) ($c->PU ?? 0),
                'pc' => (float) ($c->PC ?? 0),
                'stock' => (float) ($c->CANTIDAD ?? 0),
                'unidad' => trim((string) ($c->UNIDAD ?? '')),
            ]);

        return response()->json($productos);
    }
}
