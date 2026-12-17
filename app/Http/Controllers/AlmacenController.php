<?php

namespace App\Http\Controllers;

use App\Enums\MotivoMovimiento;
use App\Enums\Turno;
use App\Models\Cuenta;
use App\Services\Almacen\RegistrarMovimiento;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Salidas y entradas de productos desde celular o tablet (requerimiento b), con registros
 * iguales al sistema anterior (requerimiento d). El usuario es el que inició sesión.
 */
class AlmacenController extends Controller
{
    public function create(): View
    {
        return view('almacen.create', [
            'motivos' => MotivoMovimiento::cases(),
            'turnos' => Turno::cases(),
            'hoy' => Carbon::today()->toDateString(),
        ]);
    }

    /** Búsqueda de productos para el formulario (JSON). */
    public function buscar(Request $request): JsonResponse
    {
        $q = $request->validate(['q' => ['required', 'string', 'max:100']])['q'];

        $productos = Cuenta::query()
            ->select(['NOREG', 'DETALLE', 'PRODUCTO', 'LINK', 'UNIDAD', 'CANTIDAD', 'PC'])
            ->tipo('productos')
            ->buscar($q)
            ->orderBy('DETALLE')
            ->limit(15)
            ->get()
            ->map(fn (Cuenta $c) => [
                'noreg' => $c->NOREG,
                'detalle' => $c->DETALLE,
                'codigo' => $c->PRODUCTO ?: $c->LINK,
                'link' => $c->LINK,
                'unidad' => $c->UNIDAD,
                'stock' => (float) $c->CANTIDAD,
                'costo' => (float) $c->PC,
            ]);

        return response()->json($productos);
    }

    public function store(Request $request, RegistrarMovimiento $registrar): RedirectResponse
    {
        $clases = [MotivoMovimiento::SALIDA, MotivoMovimiento::ENTRADA];

        $datos = $request->validate([
            'clase' => ['required', Rule::in($clases)],
            'tipo_mov' => [
                'required',
                Rule::enum(MotivoMovimiento::class),
                function (string $campo, mixed $valor, \Closure $falla) use ($request) {
                    $motivo = MotivoMovimiento::tryFrom((string) $valor);
                    if ($motivo && $motivo->clase() !== $request->input('clase')) {
                        $falla("«{$motivo->etiqueta()}» no corresponde a una {$request->input('clase')}.");
                    }
                },
            ],
            'glosa' => ['nullable', 'string', 'max:100'],
            'tipo_doc' => ['nullable', 'string', 'max:4', 'regex:/^[\pL\pN]+$/u'],
            'documento' => ['nullable', 'string', 'max:20', 'regex:/^[\pL\pN\-\/]+$/u'],
            'turno' => ['required', Rule::enum(Turno::class)],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1', 'max:'.config('inventario.max_productos')],
            'items.*.producto' => ['required', 'integer', 'min:1'],
            'items.*.cantidad' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999'],
        ], [
            'clase.required' => 'Elige si es una salida o una entrada.',
            'clase.in' => 'La clase debe ser salida o entrada.',
            'tipo_mov.required' => 'Elige el detalle del movimiento.',
            'tipo_mov.enum' => 'El detalle del movimiento no es válido.',
            'glosa.max' => 'La glosa admite hasta 100 caracteres.',
            'tipo_doc.max' => 'El tipo de documento admite hasta 4 caracteres.',
            'tipo_doc.regex' => 'El tipo de documento solo admite letras y números.',
            'documento.max' => 'El número de documento admite hasta 20 caracteres.',
            'documento.regex' => 'El número de documento solo admite letras, números, guiones y /.',
            'turno.required' => 'Elige el turno.',
            'turno.enum' => 'El turno no es válido.',
            'fecha.required' => 'Indica la fecha.',
            'fecha.date_format' => 'La fecha no es válida.',
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'items.required' => 'Agrega al menos un producto.',
            'items.min' => 'Agrega al menos un producto.',
            'items.max' => 'Se admiten hasta :max productos por documento.',
            'items.*.producto.*' => 'El producto seleccionado no es válido.',
            'items.*.cantidad.required' => 'Indica la cantidad.',
            'items.*.cantidad.numeric' => 'La cantidad debe ser un número.',
            'items.*.cantidad.gt' => 'La cantidad debe ser mayor que cero.',
            'items.*.cantidad.decimal' => 'La cantidad admite hasta 4 decimales.',
            'items.*.cantidad.max' => 'La cantidad es demasiado grande.',
        ]);

        $motivo = MotivoMovimiento::from($datos['tipo_mov']);
        $cabecera = [
            'glosa' => isset($datos['glosa']) ? mb_strtoupper(trim($datos['glosa'])) : null,
            'tipo_doc' => $datos['tipo_doc'] ?? 'Doc',
            'documento' => $datos['documento'] ?? null,
            'turno' => (int) $datos['turno'],
            'fecha' => Carbon::parse($datos['fecha']),
        ];

        try {
            $dual = $registrar->ejecutar($motivo, $cabecera, $datos['items'], (string) $request->user()->username);
        } catch (QueryException $e) {
            if (preg_match('/lock conflict|deadlock|update conflicts/i', $e->getMessage())) {
                return back()->withInput()->withErrors([
                    'items' => 'Otro usuario está modificando uno de los productos. Vuelve a intentarlo.',
                ]);
            }

            throw $e;
        }

        $clase = $motivo->esSalida() ? 'Salida' : 'Entrada';

        return redirect()
            ->route('almacen.create')
            ->with('exito', "{$clase} registrada ({$motivo->etiqueta()}, ".count($datos['items'])." producto(s)). Asiento DUAL {$dual}.")
            ->with('almacen.ultimo_dual', $dual);
    }
}
