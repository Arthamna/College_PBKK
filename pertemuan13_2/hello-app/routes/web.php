<?php

use App\Http\Controllers\HelloController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/hello', function () {
    return response('Hello World', 200, ['Content-Type' => 'text/plain']);
})->name('hello');

Route::get('/halo-juga', [HelloController::class, 'show'])->name('hello.blade');
