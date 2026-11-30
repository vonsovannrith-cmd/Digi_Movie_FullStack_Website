
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | TMDB API Configuration
    |--------------------------------------------------------------------------
    */

    'base_url' => env(
        'TMDB_BASE_URL',
        'https://api.themoviedb.org/3'
    ),

    'access_token' => env('TMDB_ACCESS_TOKEN'),

    'image_base_url' => env(
        'TMDB_IMAGE_BASE_URL',
        'https://image.tmdb.org/t/p'
    ),

    'language' => 'en-US',

    'timeout' => 15,

];
