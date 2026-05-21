<?php

use App\Http\Controllers\Api\LeadForwardController;
use App\Http\Controllers\Api\ContactLeadForwardController;
use App\Http\Controllers\Api\InternalAsesorLeadForwardController;
use App\Http\Controllers\Api\PostventaLeadForwardController;
use App\Http\Controllers\Api\SeminuevoSellLeadForwardController;
use App\Http\Controllers\Api\TestdriveLeadForwardController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'app' => 'roberts-lead-middleware',
]));

Route::post('/leads/quote', [LeadForwardController::class, 'store']);
Route::post('/leads/internal-asesor', [InternalAsesorLeadForwardController::class, 'store']);
Route::post('/leads/contact', [ContactLeadForwardController::class, 'store']);
Route::post('/leads/postventa', [PostventaLeadForwardController::class, 'store']);
Route::post('/leads/testdrive', [TestdriveLeadForwardController::class, 'store']);
Route::post('/leads/seminuevo-sell', [SeminuevoSellLeadForwardController::class, 'store']);
