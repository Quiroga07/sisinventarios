<?php

namespace App\Enums;

/**
 * Turno del formulario (REGISTRO.TURNO). Mañana = 0 está confirmado por salidas.xlsx;
 * en REGISTRO también aparecen 1 y 2, que se toman como Tarde y Noche.
 */
enum Turno: int
{
    case Manana = 0;
    case Tarde = 1;
    case Noche = 2;

    public function etiqueta(): string
    {
        return match ($this) {
            self::Manana => 'Mañana',
            self::Tarde => 'Tarde',
            self::Noche => 'Noche',
        };
    }
}
