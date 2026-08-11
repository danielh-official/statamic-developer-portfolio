<?php

use App\Http\Controllers\Api\ProjectStatsController;
use Illuminate\Support\Facades\Route;

Route::get('projects/stats', ProjectStatsController::class)
    ->middleware('throttle:projects-stats');
