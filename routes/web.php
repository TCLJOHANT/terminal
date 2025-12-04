<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TerminalController;
use LaravLite\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::get('/check-session', [AuthController::class, 'checkSession']);
Route::get('/logout', [AuthController::class, 'logout']);

Route::get('/', [TerminalController::class, 'index']);
Route::post('/run-command', [TerminalController::class, 'run']);
Route::get('/output-comando/{terminalId}/{indiceDeLectura}', [TerminalController::class, 'output']);
Route::delete('/destroy-terminal', [TerminalController::class, 'destroy']);
Route::post('/add-terminal', [TerminalController::class, 'addTerminal']);
