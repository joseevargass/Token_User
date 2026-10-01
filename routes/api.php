<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/users', [UserController::class, 'getFirstTenUsers']);
Route::post('/users', [UserController::class, 'createUser']);
Route::post('/login', [UserController::class, 'login']);
Route::put('/users/update-name', [UserController::class, 'updateName']);
