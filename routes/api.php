<?php

use App\Http\Controllers\CampaignController;
use App\Models\Campaign;
use Illuminate\Support\Facades\Route;

// API pública de solo lectura.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/campaigns', fn () => Campaign::with('user', 'category')->where('status', 'activa')->get()->map(CampaignController::card(...)));
    Route::get('/stats', fn () => CampaignController::stats());
});
