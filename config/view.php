<?php

return [
    /*
    |--------------------------------------------------------------------------
    | View Storage Paths
    |--------------------------------------------------------------------------
    |
    | Most templating systems load templates from disk. Here you may specify
    | an array of paths that should be checked for your views. Of course
    | the usual Laravel view path has already been registered for you
    | so that you don't have to register anything here.
    |
    */

    'paths' => [
        resource_path('views'),
    ],

    /*
    |--------------------------------------------------------------------------
    | View Compilation Path
    |--------------------------------------------------------------------------
    |
    | Here you may specify the path where Blade should store all compiled
    | views for your application. This path is invoked when the view
    | is first rendered and the compilation process completes.
    |
    */

    'compiled' => env('VIEW_COMPILED_PATH', storage_path('framework/views')),
];
