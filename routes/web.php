<?php

use App\Http\Controllers\AIController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PromptController;


Route::get('/ai', [AIController::class, 'index']);
Route::post('/ai/generate-stream', [AIController::class, 'generateStream']);
Route::post('/ai/save-files', [AIController::class, 'saveFiles']); // opsi 2
