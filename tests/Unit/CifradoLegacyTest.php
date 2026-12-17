<?php

namespace Tests\Unit;

use App\Support\CifradoLegacy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Port de cifrado.pas: debe producir exactamente lo mismo que encriptasimple2 / desencriptasimple2.
 */
class CifradoLegacyTest extends TestCase
{
    /** Muestras copiadas a mano de cifrado.pas (no de la clase), para detectar errores de transcripción. */
    public static function muestras(): array
    {
        return [
            'dígito 0' => ['0', 'M'],
            'dígito 9' => ['9', 'e'],
            'punto y coma' => [';', '/'],
            'arroba' => ['@', 'b'],
            'A mayúscula' => ['A', '?'],
            'D a barra invertida' => ['D', '\\'],
            'Z mayúscula' => ['Z', '5'],
            'barra invertida' => ['\\', 'Q'],
            'acento grave' => ['`', 'C'],
            'a minúscula' => ['a', '6'],
            'n minúscula' => ['n', ';'],
            'z minúscula' => ['z', 'm'],
            'llave abre' => ['{', '@'],
            'virgulilla' => ['~', 'E'],
        ];
    }

    #[DataProvider('muestras')]
    public function test_cifra_cada_caracter_como_el_sistema_anterior(string $original, string $cifrado): void
    {
        $this->assertSame($cifrado, CifradoLegacy::encriptar($original));
        $this->assertSame($original, CifradoLegacy::desencriptar($cifrado));
    }

    public function test_la_tabla_cubre_del_0_a_la_virgulilla_sin_repetir(): void
    {
        $esperados = array_map('chr', range(ord('0'), ord('~')));

        // PHP guarda las claves '0'..'9' como enteros; se comparan como texto.
        $this->assertSame($esperados, array_map('strval', array_keys(CifradoLegacy::CIFRAR)));
        $this->assertCount(79, array_unique(CifradoLegacy::CIFRAR));
    }

    public function test_descifrar_es_la_inversa_exacta_de_cifrar(): void
    {
        $this->assertEqualsCanonicalizing(array_flip(CifradoLegacy::CIFRAR), CifradoLegacy::DESCIFRAR);
    }

    public function test_cifra_una_clave_completa_caracter_por_caracter(): void
    {
        // A→?  c→:  c→:  e→L  s→A  o→k  @→b  &(igual)  0→M  1→j  2→y
        $this->assertSame('?::LAkb&Mjy', CifradoLegacy::encriptar('Acceso@&012'));
        $this->assertSame('Acceso@&012', CifradoLegacy::desencriptar('?::LAkb&Mjy'));
    }

    public function test_ida_y_vuelta_con_todos_los_caracteres_mapeados(): void
    {
        $todos = implode('', array_keys(CifradoLegacy::CIFRAR));

        $this->assertNotSame($todos, CifradoLegacy::encriptar($todos));
        $this->assertSame($todos, CifradoLegacy::desencriptar(CifradoLegacy::encriptar($todos)));
    }

    public function test_los_caracteres_fuera_de_la_tabla_quedan_iguales(): void
    {
        $fuera = ' !"#$%&\'()*+,-.ñÑáé';

        $this->assertSame($fuera, CifradoLegacy::encriptar($fuera));
    }

    public function test_cadena_vacia(): void
    {
        $this->assertSame('', CifradoLegacy::encriptar(''));
        $this->assertSame('', CifradoLegacy::desencriptar(''));
    }

    public function test_distingue_mayusculas(): void
    {
        $this->assertNotSame(CifradoLegacy::encriptar('clave'), CifradoLegacy::encriptar('CLAVE'));
    }

    public function test_coincide_caracter_por_caracter_con_el_archivo_cifrado_pas(): void
    {
        $ruta = dirname(__DIR__, 2).'/docs/examen/insumos/cifrado.pas';
        $this->assertFileExists($ruta);

        $pascal = file_get_contents($ruta);
        $inicio = strpos($pascal, 'function uencriptasimple2');
        $fin = strpos($pascal, 'function udesencriptasimple2');
        $bloque = substr($pascal, $inicio, $fin - $inicio);

        preg_match_all("/if S='(.)' Then T:='(.)';/", $bloque, $coincidencias, PREG_SET_ORDER);
        $this->assertCount(79, $coincidencias);

        foreach ($coincidencias as [, $original, $cifrado]) {
            $this->assertSame($cifrado, CifradoLegacy::encriptar($original), "Fallo al cifrar {$original}");
            $this->assertSame($original, CifradoLegacy::desencriptar($cifrado), "Fallo al descifrar {$cifrado}");
        }
    }
}
