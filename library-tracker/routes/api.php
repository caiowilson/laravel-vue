<?php

use App\Support\AdvancedRoute;
use App\Http\Controllers\API\AuthAPIController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthAPIController::class, 'login']);
Route::post('/logout', [AuthAPIController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/user', [AuthAPIController::class, 'me'])->middleware('auth:sanctum');

Route::group([
    'as'        => '/v1',
    'prefix'    => '/v1',
    'middleware'=> ['auth:sanctum'],
], function () {
    AdvancedRoute::controllers([
        'authors' => \App\Http\Controllers\API\AuthorAPIController::class,
        'books'   => \App\Http\Controllers\API\BookAPIController::class,
        'loans'   => \App\Http\Controllers\API\LoanAPIController::class,
        'users'   => \App\Http\Controllers\API\UserAPIController::class,
    ]);
});
