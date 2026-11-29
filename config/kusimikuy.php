<?php

/*
|--------------------------------------------------------------------------
| Parámetros de impacto social de KusiMikuy
|--------------------------------------------------------------------------
| Factores usados por App\Services\CalcularImpacto. Se pueden ajustar por
| variables de entorno sin tocar el código.
*/
return [
    // Raciones nutricionales estimadas que se obtienen por cada kg de alimento.
    'raciones_por_kg' => (float) env('KUSIMIKUY_RACIONES_POR_KG', 3.5),

    // Administrador inicial que crea AdminSeeder (se leen aquí para que funcione con config:cache).
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrador KusiMikuy'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Emisiones de CO2 equivalente evitadas por cada kg de alimento rescatado.
    'co2_por_kg' => (float) env('KUSIMIKUY_CO2_POR_KG', 2.5),
];
