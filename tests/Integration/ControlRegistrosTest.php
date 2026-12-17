<?php

namespace Tests\Integration;

use App\Models\Cuenta;
use App\Services\Almacen\RegistrarTraslado;
use App\Services\ControlRegistros;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Throwable;

/**
 * Control de registros e integridad por DUAL contra STORE_PRUEBAS.FDB; todo se revierte.
 */
class ControlRegistrosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->usaBaseDePruebas()) {
            $this->markTestSkipped('Requiere base *PRUEBAS*.');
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

    public function test_audita_asiento_nuevo_como_cuadrado_y_lo_excluye_de_descuadrados(): void
    {
        $productos = Cuenta::query()
            ->where('ULINK', '20801')
            ->where('ESPRODUCTO', Cuenta::TIPO_PRODUCTO)
            ->where('CANTIDAD', '>=', 2)
            ->where('PC', '>', 0)
            ->orderBy('NOREG')
            ->limit(2)
            ->get();

        $this->assertCount(2, $productos);

        $hoy = Carbon::today();
        $r = app(RegistrarTraslado::class)->ejecutar(
            $productos[0]->NOREG,
            $productos[1]->NOREG,
            '1',
            '1',
            'PRUEBAS',
            $hoy,
        );

        $control = app(ControlRegistros::class);
        $resultado = $control->consultar([
            'desde' => $hoy->toDateString(),
            'hasta' => $hoy->toDateString(),
            'nick' => 'PRUEBAS',
            'sesion' => 30,
        ]);

        $asiento = collect($resultado['asientos'])->firstWhere('dual', $r['dual']);
        $this->assertNotNull($asiento, 'El asiento recién creado debe aparecer en el control.');
        $this->assertSame(3, $asiento['lineas']);
        $this->assertSame('0.000000', $asiento['suma_monto']);
        $this->assertTrue($asiento['cuadrado']);
        $this->assertSame('PRUEBAS', $asiento['nick']);

        $soloDescuadrados = $control->consultar([
            'desde' => $hoy->toDateString(),
            'hasta' => $hoy->toDateString(),
            'nick' => 'PRUEBAS',
            'sesion' => 30,
            'solo_descuadrados' => true,
        ]);

        $this->assertNull(collect($soloDescuadrados['asientos'])->firstWhere('dual', $r['dual']));

        $this->get('/control-registros?desde='.$hoy->toDateString().'&nick=PRUEBAS&sesion=30')
            ->assertOk()
            ->assertSee((string) $r['dual'])
            ->assertSee('Cuadrado');

        $this->get(route('registros.show', $r['dual']))
            ->assertOk()
            ->assertSee('Total del asiento (DUAL '.$r['dual'].')')
            ->assertSee('Cuadrado');
    }
}
