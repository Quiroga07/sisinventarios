<?php

/*
| Reglas para grabar movimientos de almacén en REGISTRO, copiadas del sistema actual.
*/
return [

    // Cuenta contrapartida de salidas y sobrantes (CUENTAS.LINK 5932 = "Utilidades Empresa").
    'cuenta_contrapartida' => env('INVENTARIO_CUENTA_CONTRAPARTIDA', '5932'),

    // Generador de NOREG (y de DUAL) de REGISTRO.
    'generador' => 'GENNROREG',

    // Valores fijos de cada línea.
    'tipo_sesion' => 3,      // 3 = almacén
    'turno' => -1,
    'tipo_operacion' => 0,   // sistema solo de inventarios: sin afectación SUNAT

    // El sistema actual permite stock negativo; aquí se bloquea salvo que se habilite.
    'permitir_stock_negativo' => (bool) env('INVENTARIO_PERMITIR_STOCK_NEGATIVO', false),

    // Máximo de productos por operación.
    'max_productos' => 100,
];
