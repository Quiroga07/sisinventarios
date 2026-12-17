<?php

namespace App\Enums;

/**
 * "Detalle Mov." del formulario de salidas/entradas del sistema anterior (formSalidas.jpg).
 *
 * Cada motivo graba su contrapartida en la cuenta que el sistema anterior tiene configurada en
 * CONFIGURACION (CATEGORIA = 'CUENTAS'). Verificado en STOREF:
 *   Merma     -> CUENTA_MERMAS     = 593109 "Mermas"             (salidas.xlsx y asientos DUAL 7939, 207573)
 *   Salidas   -> CUENTA_DESCARGAS  = 5932   "Utilidades Empresa" (asiento DUAL 40934)
 *   Sobrantes -> CUENTA_UTILIDADES = 5932   "Utilidades Empresa" (asiento DUAL 44942)
 */
enum MotivoMovimiento: string
{
    case Merma = 'merma';
    case Salidas = 'salidas';
    case Sobrantes = 'sobrantes';

    public const SALIDA = 'salida';

    public const ENTRADA = 'entrada';

    /** Texto del combo y prefijo de DETALLE, tal como lo escribe el sistema anterior. */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Merma => 'Merma',
            self::Salidas => 'Salidas',
            self::Sobrantes => 'Sobrantes',
        };
    }

    /** salida (baja stock) o entrada (sube stock). */
    public function clase(): string
    {
        return $this === self::Sobrantes ? self::ENTRADA : self::SALIDA;
    }

    public function esSalida(): bool
    {
        return $this->clase() === self::SALIDA;
    }

    /** Parámetro de CONFIGURACION que guarda la cuenta contrapartida. */
    public function parametro(): string
    {
        return match ($this) {
            self::Merma => 'CUENTA_MERMAS',
            self::Salidas => 'CUENTA_DESCARGAS',
            self::Sobrantes => 'CUENTA_UTILIDADES',
        };
    }

    /** Cuenta que se usa si CONFIGURACION no tiene el parámetro. */
    public function cuentaPorDefecto(): string
    {
        return $this === self::Merma ? '593109' : '5932';
    }

    /** @return list<self> */
    public static function deClase(string $clase): array
    {
        return array_values(array_filter(self::cases(), fn (self $m) => $m->clase() === $clase));
    }
}
