<?php

namespace App\Services;

use App\Support\TipoSesion;
use Illuminate\Support\Facades\DB;

/**
 * Auditoría e integridad contable de REGISTRO agrupada por asiento (DUAL).
 * Solo lectura: verifica que SUM(MONTO) por DUAL cuadre a cero y expone usuario y operación.
 */
class ControlRegistros
{
    public const TOLERANCIA = '0.000100';

    public const LIMITE = 150;

    public const DIAS_POR_DEFECTO = 30;

    public static function decimal(string|float|int|null $valor): string
    {
        if ($valor === null) {
            return '0.000000';
        }

        $texto = trim((string) $valor);
        if ($texto === '') {
            return '0.000000';
        }

        $normalizado = preg_match('/^[+-]?\d+(?:\.\d+)?$/', $texto)
            ? bcadd($texto, '0', 6)
            : number_format((float) $texto, 6, '.', '');

        return bccomp($normalizado, '0', 6) === 0 ? '0.000000' : $normalizado;
    }

    public static function estaCuadrado(string|float|int|null $sumaMonto): bool
    {
        $abs = ltrim(self::decimal($sumaMonto), '-');

        return bccomp($abs, self::TOLERANCIA, 6) <= 0;
    }

    public static function etiquetaSesion(?int $codigo): string
    {
        if ($codigo === 30) {
            return 'Traslado';
        }

        return TipoSesion::etiqueta($codigo);
    }

    /**
     * @return array{
     *     dual: int,
     *     primer_noreg: int,
     *     fecha: ?string,
     *     nick: string,
     *     tipo_sesion: ?int,
     *     lineas: int,
     *     suma_monto: string,
     *     cuadrado: bool
     * }
     */
    public static function normalizarFila(object|array $fila): array
    {
        $datos = (array) $fila;
        $tipoSesion = $datos['TIPO_SESION'] ?? null;
        $sumaMonto = self::decimal($datos['SUMA_MONTO'] ?? 0);

        return [
            'dual' => (int) ($datos['DUAL'] ?? 0),
            'primer_noreg' => (int) ($datos['PRIMER_NOREG'] ?? 0),
            'fecha' => isset($datos['FECHA']) ? trim((string) $datos['FECHA']) : null,
            'nick' => trim((string) ($datos['NICK'] ?? '')),
            'tipo_sesion' => $tipoSesion !== null ? (int) $tipoSesion : null,
            'lineas' => (int) ($datos['LINEAS'] ?? 0),
            'suma_monto' => $sumaMonto,
            'cuadrado' => self::estaCuadrado($sumaMonto),
        ];
    }

    /**
     * @param  array<int, array{cuadrado: bool, lineas: int}>  $asientos
     * @return array{total: int, cuadrados: int, descuadrados: int, total_lineas: int, integro: bool}
     */
    public static function resumir(array $asientos): array
    {
        $total = count($asientos);
        $cuadrados = 0;
        $totalLineas = 0;

        foreach ($asientos as $asiento) {
            if (! empty($asiento['cuadrado'])) {
                $cuadrados++;
            }
            $totalLineas += (int) ($asiento['lineas'] ?? 0);
        }

        $descuadrados = $total - $cuadrados;

        return [
            'total' => $total,
            'cuadrados' => $cuadrados,
            'descuadrados' => $descuadrados,
            'total_lineas' => $totalLineas,
            'integro' => $descuadrados === 0,
        ];
    }

    /**
     * @param  array{desde?: ?string, hasta?: ?string, nick?: ?string, sesion?: int|string|null, solo_descuadrados?: bool}  $filtros
     * @return array{asientos: list<array>, resumen: array}
     */
    public function consultar(array $filtros = []): array
    {
        $where = ['DUAL IS NOT NULL', 'DUAL > 0'];
        $bindings = [];

        if (! empty($filtros['desde'])) {
            $where[] = 'FECHA >= ?';
            $bindings[] = $filtros['desde'];
        }

        if (! empty($filtros['hasta'])) {
            $where[] = 'FECHA <= ?';
            $bindings[] = $filtros['hasta'];
        }

        $nick = trim((string) ($filtros['nick'] ?? ''));
        if ($nick !== '') {
            $where[] = 'UPPER(TRIM(NICK)) CONTAINING UPPER(?)';
            $bindings[] = $nick;
        }

        $sesion = isset($filtros['sesion']) && $filtros['sesion'] !== '' ? (int) $filtros['sesion'] : null;
        if ($sesion !== null) {
            if ($sesion === 0 || $sesion >= 10) {
                $where[] = 'TIPO_SESION = ?';
                $bindings[] = $sesion;
            } else {
                $where[] = '(TIPO_SESION = ? OR (TIPO_SESION >= ? AND TIPO_SESION <= ?))';
                $bindings[] = $sesion;
                $bindings[] = $sesion * 10;
                $bindings[] = $sesion * 10 + 9;
            }
        }

        $having = ! empty($filtros['solo_descuadrados'])
            ? 'HAVING ABS(CAST(COALESCE(SUM(MONTO), 0) AS DOUBLE PRECISION)) > 0.0001'
            : '';

        // Firebird 4/5 promueve SUM(NUMERIC(18,6)) a INT128; se castea a VARCHAR para evitar desajuste en pdo_firebird.
        $sql = sprintf(
            'SELECT FIRST %d
                DUAL,
                MIN(NOREG) AS PRIMER_NOREG,
                MIN(FECHA) AS FECHA,
                MIN(TRIM(NICK)) AS NICK,
                MIN(TIPO_SESION) AS TIPO_SESION,
                COUNT(*) AS LINEAS,
                CAST(COALESCE(SUM(MONTO), 0) AS VARCHAR(40)) AS SUMA_MONTO
            FROM REGISTRO
            WHERE %s
            GROUP BY DUAL
            %s
            ORDER BY DUAL DESC',
            self::LIMITE,
            implode(' AND ', $where),
            $having
        );

        $filas = DB::connection('firebird')->select($sql, $bindings);
        $asientos = array_map(fn (object $fila) => self::normalizarFila($fila), $filas);

        return [
            'asientos' => $asientos,
            'resumen' => self::resumir($asientos),
        ];
    }
}
