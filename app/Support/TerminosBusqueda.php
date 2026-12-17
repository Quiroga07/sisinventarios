<?php

namespace App\Support;

use App\Models\Cuenta;

/**
 * Normaliza términos de búsqueda ingresados por el usuario (separados por ";").
 */
class TerminosBusqueda
{
    /**
     * Divide la consulta por ";" y descarta segmentos vacíos o con solo espacios.
     *
     * @return array<int, string>
     */
    public static function dividir(?string $texto): array
    {
        if ($texto === null) {
            return [];
        }

        $partes = array_map('trim', explode(';', $texto));

        return array_values(array_filter($partes, fn (string $parte) => $parte !== ''));
    }

    /**
     * Evita errores "string right truncation" en Firebird al comparar contra CUENTAS.PRODUCTO.
     */
    public static function cabeEnProducto(string $termino): bool
    {
        return mb_strlen($termino) <= Cuenta::LARGO_PRODUCTO;
    }
}
