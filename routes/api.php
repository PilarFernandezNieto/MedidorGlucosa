<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GatoController;
use App\Http\Controllers\Api\InformePdfController;
use App\Http\Controllers\Api\MedicionGlucosaController;
use App\Http\Controllers\Api\RegistroPesoController;
use App\Http\Controllers\Api\SesionGlucosaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/usuario', [AuthController::class, 'usuario']);

    Route::get('/gato', [GatoController::class, 'show']);
    Route::post('/gato', [GatoController::class, 'store']);
    Route::put('/gato', [GatoController::class, 'update']);

    Route::get('/sesiones', [SesionGlucosaController::class, 'index']);
    Route::post('/sesiones', [SesionGlucosaController::class, 'store']);
    Route::get('/sesiones/{sesion}', [SesionGlucosaController::class, 'show']);
    Route::put('/sesiones/{sesion}', [SesionGlucosaController::class, 'update']);
    Route::delete('/sesiones/{sesion}', [SesionGlucosaController::class, 'destroy']);

    Route::put('/sesiones/{sesion}/mediciones/{orden}', [MedicionGlucosaController::class, 'upsert'])
        ->whereIn('orden', ['1', '2', '3']);
    Route::delete('/sesiones/{sesion}/mediciones/{orden}', [MedicionGlucosaController::class, 'destroy'])
        ->whereIn('orden', ['1', '2', '3']);

    Route::get('/pesos', [RegistroPesoController::class, 'index']);
    Route::post('/pesos', [RegistroPesoController::class, 'store']);
    Route::put('/pesos/{registroPeso}', [RegistroPesoController::class, 'update']);
    Route::delete('/pesos/{registroPeso}', [RegistroPesoController::class, 'destroy']);

    Route::get('/informes/pdf', InformePdfController::class);
});
