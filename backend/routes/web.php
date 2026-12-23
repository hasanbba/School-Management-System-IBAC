<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $index = public_path('index.html');

    return is_file($index) ? response()->file($index) : view('welcome');
});

Route::get('/{path}', function () {
    $index = public_path('index.html');

    abort_unless(is_file($index), 404);

    return response()->file($index);
})->where('path', '^(?!api(?:/|$)).*');
