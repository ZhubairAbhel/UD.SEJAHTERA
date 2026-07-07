<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard', ['authMode' => 'login']);
})->name('dashboard');

Route::get('/login', function () {
    return view('dashboard', ['authMode' => 'login']);
})->name('login.page');

Route::get('/register', function () {
    return view('dashboard', ['authMode' => 'register']);
})->name('register.page');
