<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageAnalysisController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Image Analysis Routes
Route::prefix('analysis')->group(function () {
    // Health check
    Route::get('/health', [ImageAnalysisController::class, 'healthCheck']);
    
    // Analyze single image
    Route::post('/analyze-image', [ImageAnalysisController::class, 'analyzeImage']);
    
    // Batch analyze capture session
    Route::post('/batch-analyze', [ImageAnalysisController::class, 'batchAnalyzeSession']);
    
    // Get session statistics
    Route::get('/session/{sessionId}/statistics', [ImageAnalysisController::class, 'getSessionStatistics']);
});
