<?php

declare(strict_types=1);

use App\Http\Controllers\RecordingSceneController;
use Illuminate\Support\Facades\Route;

Route::prefix('_recording')
    ->name('recording.')
    ->group(function (): void {
        Route::get('/{scene}', RecordingSceneController::class)
            ->whereIn('scene', ['01-carga', '02-riesgos', '03-acciones', '04-contexto'])
            ->name('scene');
    });
