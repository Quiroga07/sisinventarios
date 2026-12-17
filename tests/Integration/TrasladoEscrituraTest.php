<?php

namespace Tests\Integration;

use App\Models\Cuenta;
use App\Services\Almacen\RegistrarTraslado;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Traslados reales contra la copia STORE_PRUEBAS.FDB; cada prueba se revierte.
 */
class TrasladoEscrituraTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->usaBaseDePruebas()) {
            $this->markTestSkipped('Las pruebas de escritura solo corren contra una base *PRUEBAS*.');
        }

        try {
            DB::connection('firebird')->getPdo();
        } catch (Throwable $e) {
            $this->markTestSkipped('Copia de pruebas no disponible: '.$e->getMessage());
        }

        DB::connection('firebird')->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->usaBaseDePruebas() && DB::connection('firebird')->transactionLevel() > 0) {
            DB::connection('firebird')->rollBack(0);
        }

        parent::tearDown();
    }

    /** @return array{0: Cuenta, 1: Cuenta} */
    private function parDeProductos(): array
    {
        $productos = Cuenta::query()
            ->where('ULINK', '20801')
            ->where('ESPRODUCTO', Cuenta::TIPO_PRODUCTO)
            ->where('CANTIDAD', '>=', 2)
            ->where('PC', '>', 0)
            ->orderBy('NOREG')
            ->limit(2)
            ->get();

        $this->assertCount(2, $productos, 'Se requieren al menos 2 productos de 20801 con stock >= 2.');

        return [$productos[0], $productos[1]];
    }

    private function stock(int $noreg): float
    {
        return (float) Cuenta::whereKey($noreg)->value('CANTIDAD');
    }

    public function test_traslado_descuenta_origen_aumenta_destino_y_cuadra_a_cero(): void
    {
        [$origen, $destino] = $this->parDeProductos();
        $stockOrigenInicial = $this->stock($origen->NOREG);
        $stockDestinoInicial = $this->stock($destino->NOREG);

        $r = app(RegistrarTraslado::class)->ejecutar(
            $origen->NOREG,
            $destino->NOREG,
            '2',
            '2',
            'PRUEBAS',
            Carbon::today(),
        );

        $this->assertEqualsWithDelta($stockOrigenInicial - 2, $this->stock($origen->NOREG), 0.0001);
        $this->assertEqualsWithDelta($stockDestinoInicial + 2, $this->stock($destino->NOREG), 0.0001);

        $lineas = DB::connection('firebird')->table('REGISTRO')->where('DUAL', $r['dual'])->orderBy('NOREG')->get();

        $this->assertCount(3, $lineas);
        $this->assertSame($r['dual'], (int) $lineas[0]->NOREG);
        $this->assertSame([30, 30, 30], $lineas->map(fn ($l) => (int) $l->TIPO_SESION)->all());
        $this->assertSame([trim($origen->LINK), trim($destino->LINK), trim($destino->LINK)], $lineas->map(fn ($l) => trim($l->ULINK))->all());
        $this->assertStringStartsWith('TRASLADO A ', trim((string) $lineas[0]->DETALLE));
        $this->assertStringStartsWith('TRASLADO DE ', trim((string) $lineas[1]->DETALLE));
        $this->assertStringStartsWith('Dif. por traslado de productos ', trim((string) $lineas[2]->DETALLE));
        $this->assertEqualsWithDelta(0, (float) $lineas->sum(fn ($l) => (float) $l->MONTO), 0.000001);
    }

    public function test_formulario_http_registra_traslado(): void
    {
        [$origen, $destino] = $this->parDeProductos();

        $respuesta = $this->postJson('/traslados', [
            'origen' => $origen->NOREG,
            'destino' => $destino->NOREG,
            'cantidad_origen' => '1',
            'cantidad_destino' => '1',
            'fecha' => Carbon::today()->toDateString(),
        ])->assertCreated();

        $dual = $respuesta->json('dual');
        $this->assertSame(route('registros.show', $dual), $respuesta->json('url'));
        $this->assertCount(3, DB::connection('firebird')->table('REGISTRO')->where('DUAL', $dual)->get());
    }

    public function test_rechaza_mismo_producto_y_stock_insuficiente_sin_grabar(): void
    {
        [$origen, $destino] = $this->parDeProductos();
        $max = DB::connection('firebird')->table('REGISTRO')->max('NOREG');

        try {
            app(RegistrarTraslado::class)->ejecutar($origen->NOREG, $origen->NOREG, '1', '1', 'PRUEBAS', Carbon::today());
            $this->fail('Debió rechazar el mismo producto como origen y destino.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('destino', $e->errors());
        }

        if (! config('inventario.permitir_stock_negativo', false)) {
            $exceso = (string) ($this->stock($origen->NOREG) + 100);

            try {
                app(RegistrarTraslado::class)->ejecutar($origen->NOREG, $destino->NOREG, $exceso, '1', 'PRUEBAS', Carbon::today());
                $this->fail('Debió rechazar stock insuficiente.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('cantidad_origen', $e->errors());
            }
        }

        $this->assertSame($max, DB::connection('firebird')->table('REGISTRO')->max('NOREG'));
    }
}
