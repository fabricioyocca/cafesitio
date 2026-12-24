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
    | Hora en que termina la jornada del personal. Quien está asignado a una sucursal solo
    | por un día conserva el acceso hasta esta hora de la madrugada siguiente.
    */

    'staff_day_ends_at' => 4,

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

    /*
    |--------------------------------------------------------------------------
    | Pedidos para llevar
    |--------------------------------------------------------------------------
    |
    | Horario de retiro por día (1 es lunes y 7 es domingo; null si está cerrado).
    | 'hours' y 'closed_dates' son solo los valores iniciales: una vez guardados en
    | cada sucursal, valen los del panel.
    |
    */

    'takeaway' => [
        'hours' => [
            1 => ['08:00', '20:00'],
            2 => ['08:00', '20:00'],
            3 => ['08:00', '20:00'],
            4 => ['08:00', '20:00'],
            5 => ['08:00', '20:00'],
            6 => ['09:00', '20:00'],
            7 => ['09:00', '14:00'],
        ],

        // Días sin retiros, como mes-día (todos los años) o año-mes-día (una sola vez).
        'closed_dates' => ['12-25', '01-01'],
        'slot_minutes' => 30,

        // Lo que se prepara en el momento.
        'preparation_minutes' => 20,
        'kitchen_minutes_before' => 30,
        'prepaid_days' => 7,
        'payment_minutes' => 60,

        // Encargos. La anticipación es también el tiempo con el que aparecen en la cocina.
        'request_notice_hours' => 24,
        'request_days' => 30,
        'max_waiting_requests' => 3,
    ],

];
