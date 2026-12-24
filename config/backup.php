<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Copias de seguridad
    |--------------------------------------------------------------------------
    |
    | Cada copia es un .zip con la base de datos y las imágenes subidas. Guardarlas
    | solo en la misma computadora no alcanza: BACKUP_COPY_PATH es una segunda
    | carpeta, por ejemplo un disco externo o una que se sincronice con la nube.
    |
    */

    'path' => storage_path('app/private/copias'),

    'copy_path' => env('BACKUP_COPY_PATH'),

    'keep_days' => 30,

    // Aunque sean viejas, estas últimas no se borran.
    'keep_at_least' => 5,

];
