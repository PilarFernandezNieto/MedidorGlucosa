<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

// SPA: cualquier ruta que no sea de la API la resuelve Vue Router.
Route::view('/{ruta?}', 'app')->where('ruta', '^(?!api|sanctum|up).*$');
