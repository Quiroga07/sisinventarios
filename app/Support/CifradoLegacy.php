<?php

namespace App\Support;

/**
 * Cifrado de claves del sistema legacy (port exacto de cifrado.pas: encriptasimple2 / desencriptasimple2).
 *
 * Es una sustitución carácter por carácter sobre los ASCII '0'..'~' (79 caracteres).
 * Cualquier otro carácter (espacio, ! " # $ % & ' ( ) * + , - . / y no ASCII) queda igual.
 * FBUSERSV4.CLAVE guarda la clave ya cifrada, por eso el login compara encriptar(clave ingresada) con CLAVE.
 *
 * No es un algoritmo seguro (es reversible); se mantiene solo por compatibilidad con el sistema anterior.
 */
final class CifradoLegacy
{
    /** Tabla de uencriptasimple2: carácter original => carácter cifrado. */
    public const CIFRAR = [
        '0' => 'M', '1' => 'j', '2' => 'y', '3' => 'J', '4' => '^', '5' => 'v', '6' => '=', '7' => 'q',
        '8' => 'g', '9' => 'e', ':' => 'w', ';' => '/', '<' => 'p', '=' => 'X', '>' => '`', '?' => '{',
        '@' => 'b', 'A' => '?', 'B' => 'H', 'C' => 'x', 'D' => '\\', 'E' => '4', 'F' => '8', 'G' => ']',
        'H' => '[', 'I' => 'l', 'J' => 'f', 'K' => '<', 'L' => 'R', 'M' => 'z', 'N' => 'U', 'O' => 'd',
        'P' => '}', 'Q' => 'W', 'R' => 'a', 'S' => 'o', 'T' => 'u', 'U' => 'V', 'V' => '|', 'W' => '~',
        'X' => '2', 'Y' => 'T', 'Z' => '5', '[' => '>', '\\' => 'Q', ']' => 'I', '^' => '1', '_' => 'B',
        '`' => 'C', 'a' => '6', 'b' => '_', 'c' => ':', 'd' => 'N', 'e' => 'L', 'f' => 'F', 'g' => 'O',
        'h' => '3', 'i' => '0', 'j' => 'D', 'k' => 'K', 'l' => 'h', 'm' => '7', 'n' => ';', 'o' => 'k',
        'p' => 'c', 'q' => 'Z', 'r' => '9', 's' => 'A', 't' => 'r', 'u' => 's', 'v' => 't', 'w' => 'G',
        'x' => 'P', 'y' => 'i', 'z' => 'm', '{' => '@', '|' => 'Y', '}' => 'S', '~' => 'E',    ];

    /** Tabla de udesencriptasimple2: carácter cifrado => carácter original (inversa exacta de CIFRAR). */
    public const DESCIFRAR = [
        'M' => '0', 'j' => '1', 'y' => '2', 'J' => '3', '^' => '4', 'v' => '5', '=' => '6', 'q' => '7',
        'g' => '8', 'e' => '9', 'w' => ':', '/' => ';', 'p' => '<', 'X' => '=', '`' => '>', '{' => '?',
        'b' => '@', '?' => 'A', 'H' => 'B', 'x' => 'C', '\\' => 'D', '4' => 'E', '8' => 'F', ']' => 'G',
        '[' => 'H', 'l' => 'I', 'f' => 'J', '<' => 'K', 'R' => 'L', 'z' => 'M', 'U' => 'N', 'd' => 'O',
        '}' => 'P', 'W' => 'Q', 'a' => 'R', 'o' => 'S', 'u' => 'T', 'V' => 'U', '|' => 'V', '~' => 'W',
        '2' => 'X', 'T' => 'Y', '5' => 'Z', '>' => '[', 'Q' => '\\', 'I' => ']', '1' => '^', 'B' => '_',
        'C' => '`', '6' => 'a', '_' => 'b', ':' => 'c', 'N' => 'd', 'L' => 'e', 'F' => 'f', 'O' => 'g',
        '3' => 'h', '0' => 'i', 'D' => 'j', 'K' => 'k', 'h' => 'l', '7' => 'm', ';' => 'n', 'k' => 'o',
        'c' => 'p', 'Z' => 'q', '9' => 'r', 'A' => 's', 'r' => 't', 's' => 'u', 't' => 'v', 'G' => 'w',
        'P' => 'x', 'i' => 'y', 'm' => 'z', '@' => '{', 'Y' => '|', 'S' => '}', 'E' => '~',    ];

    public static function encriptar(string $texto): string
    {
        return strtr($texto, self::CIFRAR);
    }

    public static function desencriptar(string $texto): string
    {
        return strtr($texto, self::DESCIFRAR);
    }
}
