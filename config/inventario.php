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

    /*
    | Roles web según FBUSERSV4.CATEGORIA (requerimiento a del examen).
    | ADMIN entra a todo; ALMACEN solo a ajuste de stock, traslados, entradas/salidas y buscador.
    | Las categorías que no estén aquí (por ejemplo VENDEDOR) no pueden ingresar al sistema web.
    | Para dar acceso de almacén a otra categoría: INVENTARIO_CATEGORIAS_ALMACEN=ALMACEN,VENDEDOR
    */
    'roles' => [
        'ADMIN' => array_map('trim', explode(',', strtoupper((string) env('INVENTARIO_CATEGORIAS_ADMIN', 'ADMIN')))),
        'ALMACEN' => array_map('trim', explode(',', strtoupper((string) env('INVENTARIO_CATEGORIAS_ALMACEN', 'ALMACEN')))),
    ],

    // Máximo de productos por operación.
    'max_productos' => 100,

    /*
    | Ajuste de stock por conteo físico (pantalla /ajuste-stock).
    | Solo productos hijos de la cuenta de stock; contrapartida "Sobrante y faltante".
    | DUAL = NOREG de la primera línea generada en la operación.
    */
    'ajuste' => [
        'cuenta_stock' => env('INVENTARIO_AJUSTE_CUENTA_STOCK', '20801'),
        'cuenta_contrapartida' => env('INVENTARIO_AJUSTE_CONTRAPARTIDA', '3707'),
    ],
];
