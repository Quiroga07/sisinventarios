<?php

namespace Tests\Integration;

use App\Enums\MotivoMovimiento;
use App\Models\Cuenta;
use App\Models\Registro;
use App\Services\Almacen\RegistrarMovimiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Escritura real de salidas y entradas, SOLO contra la copia STORE_PRUEBAS.FDB.
 * Cada prueba corre dentro de una transacción que se revierte al terminar.
 */
class AlmacenEscrituraTest extends TestCase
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

    private function productoConStock(float $minimo = 2, array $excluir = []): Cuenta
    {
        $producto = Cuenta::query()
            ->tipo('productos')
            ->where('CANTIDAD', '>=', $minimo)
            ->where('PC', '>', 0)
            ->whereNotIn('NOREG', $excluir ?: [0])
            ->orderBy('NOREG')
            ->first();

        $this->assertNotNull($producto, 'No hay productos con stock en la copia de pruebas.');

        return $producto;
    }

    private function stock(Cuenta $producto): string
    {
        return (string) Cuenta::whereKey($producto->NOREG)->value('CANTIDAD');
    }

    private function registrar(MotivoMovimiento $motivo, array $items, array $cabecera = []): int
    {
        return app(RegistrarMovimiento::class)->ejecutar($motivo, $cabecera + [
            'glosa' => 'POR CONTEO EN PRODUCTOS',
            'tipo_doc' => 'Doc',
            'documento' => '123456',
            'turno' => 0,
            'fecha' => now()->startOfDay(),
        ], $items, 'pruebas');
    }

    public function test_merma_graba_las_dos_lineas_de_salidas_xlsx(): void
    {
        $producto = $this->productoConStock(4);
        $antes = $this->stock($producto);

        $dual = $this->registrar(MotivoMovimiento::Merma, [['producto' => $producto->NOREG, 'cantidad' => '4']]);

        $this->assertSame(bcsub($antes, '4', 6), bcadd($this->stock($producto), '0', 6), 'El trigger no descontó el stock.');

        $lineas = Registro::where('DUAL', $dual)->orderBy('NOREG')->get();
        $this->assertCount(2, $lineas);
        $this->assertSame($dual + 1, (int) $lineas[0]->NOREG, 'El DUAL se toma del generador antes de las líneas.');
        $this->assertSame('593109', $lineas[0]->ULINK);
        $this->assertSame($producto->LINK, $lineas[1]->ULINK);
        $this->assertStringStartsWith('Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 ', $lineas[0]->DETALLE);
        $this->assertStringStartsWith('Stock Merma POR CONTEO EN PRODUCTOS Doc Nº123456; 4 ', $lineas[1]->DETALLE);
        $this->assertLessThanOrEqual(64, mb_strlen($lineas[1]->DETALLE));
        $this->assertEqualsWithDelta(0, (float) $lineas->sum('MONTO'), 0.000001);

        foreach ($lineas as $linea) {
            $this->assertSame('PRUEBAS', $linea->NICK);
            $this->assertSame('PRUEBAS', $linea->CODIGO_VENDEDOR);
            $this->assertSame(3, (int) $linea->TIPO_SESION);
            $this->assertSame(0, (int) $linea->TURNO);
            $this->assertNull($linea->TIPOOPERACION);
            $this->assertNull($linea->NUMOP);
            $this->assertSame(now()->toDateString(), $linea->FECHA->toDateString());
        }
    }

    public function test_sobrantes_aumenta_stock(): void
    {
        $producto = $this->productoConStock(0);
        $antes = $this->stock($producto);

        $dual = $this->registrar(MotivoMovimiento::Sobrantes, [['producto' => $producto->NOREG, 'cantidad' => '3.5']]);

        $this->assertSame(bcadd($antes, '3.5', 6), bcadd($this->stock($producto), '0', 6));
        $this->assertSame('5932', Registro::where('DUAL', $dual)->orderBy('NOREG')->value('ULINK'));
    }

    public function test_permite_stock_negativo_como_el_sistema_anterior(): void
    {
        $this->assertTrue(app(RegistrarMovimiento::class)->baseDePermiteStockNegativo(DB::connection('firebird')),
            'STOREF tiene PERMITIR_STOCK_NEGATIVO = SI.');

        $producto = $this->productoConStock(1);
        $retirar = bcadd($this->stock($producto), '1', 6);

        $this->registrar(MotivoMovimiento::Merma, [['producto' => $producto->NOREG, 'cantidad' => $retirar]]);

        $this->assertSame(0, bccomp('-1', $this->stock($producto), 6), 'El stock debe quedar en -1.');
    }

    public function test_si_un_producto_falla_no_graba_nada(): void
    {
        $primero = $this->productoConStock(1);
        $noProducto = Cuenta::where('LINK', '5932')->value('NOREG');
        $stockPrimero = $this->stock($primero);
        $ultimo = Registro::max('NOREG');

        try {
            $this->registrar(MotivoMovimiento::Salidas, [
                ['producto' => $primero->NOREG, 'cantidad' => '1'],
                ['producto' => $noProducto, 'cantidad' => '1'],
            ]);
            $this->fail('Debió rechazar la cuenta que no es producto.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items.1.producto', $e->errors());
        }

        $this->assertSame($ultimo, Registro::max('NOREG'), 'Se grabaron líneas pese al error.');
        $this->assertSame($stockPrimero, $this->stock($primero), 'El primer producto no debió cambiar.');
    }

    public function test_varios_productos_graba_primero_las_contrapartidas(): void
    {
        $a = $this->productoConStock(5);
        $b = $this->productoConStock(5, [$a->NOREG]);
        $stockA = $this->stock($a);

        $dual = $this->registrar(MotivoMovimiento::Salidas, [
            ['producto' => $a->NOREG, 'cantidad' => '1'],
            ['producto' => $b->NOREG, 'cantidad' => '1'],
            ['producto' => $a->NOREG, 'cantidad' => '2'],
        ]);

        $ulinks = Registro::where('DUAL', $dual)->orderBy('NOREG')->pluck('ULINK')->all();
        $this->assertSame(['5932', '5932', $a->LINK, $b->LINK], $ulinks, 'Como el sistema anterior: contrapartidas y luego productos.');
        $this->assertSame(bcsub($stockA, '3', 6), bcadd($this->stock($a), '0', 6));
    }

    public function test_rechaza_cuentas_que_no_son_productos(): void
    {
        // 5932 "Utilidades Empresa" no es producto (593109 "Mermas" figura con ESPRODUCTO = 1 en la base).
        $contrapartida = Cuenta::where('LINK', '5932')->first();

        $this->expectException(ValidationException::class);
        $this->registrar(MotivoMovimiento::Sobrantes, [['producto' => $contrapartida->NOREG, 'cantidad' => '1']]);
    }

    public function test_formulario_completo_por_http_usa_el_usuario_logueado(): void
    {
        $producto = $this->productoConStock(1);
        $ultimo = (int) Registro::max('NOREG');

        $respuesta = $this->post('/almacen', [
            'clase' => 'salida',
            'tipo_mov' => 'merma',
            'glosa' => 'por conteo',
            'tipo_doc' => 'Doc',
            'documento' => '777',
            'turno' => 1,
            'fecha' => now()->toDateString(),
            'items' => [['producto' => $producto->NOREG, 'cantidad' => '1']],
        ]);

        $respuesta->assertRedirect('/almacen/nuevo')->assertSessionHas('exito');
        $this->followRedirects($respuesta)->assertOk()->assertSee('Salida registrada');

        $lineas = Registro::where('NOREG', '>', $ultimo)->where('DETALLE', 'like', 'Merma POR CONTEO Doc Nº777;%')->get();
        $this->assertCount(1, $lineas);
        $this->assertSame(self::USUARIO_PRUEBAS, $lineas[0]->NICK);
        $this->assertSame(1, (int) $lineas[0]->TURNO);
    }

    public function test_busqueda_de_productos_json(): void
    {
        $producto = $this->productoConStock(1);

        $this->getJson('/almacen/productos?q='.urlencode($producto->DETALLE))
            ->assertOk()
            ->assertJsonFragment(['noreg' => $producto->NOREG, 'link' => $producto->LINK]);
    }
}
