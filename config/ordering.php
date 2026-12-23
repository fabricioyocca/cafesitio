<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Zona horaria del local
    |--------------------------------------------------------------------------
    |
    | La aplicación guarda las fechas en UTC. Esta zona define cuándo empieza el
    | día para la numeración de los pedidos y qué hora ve el personal.
    |
    */

    'timezone' => env('ORDERING_TIMEZONE', 'America/Argentina/Buenos_Aires'),

    /*
    |--------------------------------------------------------------------------
    | Intentos fallidos del código de mesa
    |--------------------------------------------------------------------------
    |
    | El límite por dirección es menor que el de la mesa, así una sola persona
    | no puede bloquear el ingreso de los demás. Los comensales que ya entraron
    | no se ven afectados por ninguno de los dos.
    |
    */

    'join_attempts' => [
        'per_address' => 8,
        'per_table' => 25,
        'block_minutes' => 15,
    ],

    /*
    | Minutos desde que entró un pedido hasta que la pantalla de cocina lo marca como demorado.
    */

    'late_after_minutes' => 15,

    'max_quantity' => 10,

    'max_cart_lines' => 20,

    /*
    | Pago con Mercado Pago desde el celular. Mientras un pago iniciado no vence,
    | otra persona de la mesa no puede empezar a pagar los mismos pedidos.
    */

    'checkout_minutes' => 10,

    'tip_percentages' => [10, 15],

    'max_tip' => 1_000_000,

];
