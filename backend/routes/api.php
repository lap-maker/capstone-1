<?php

use App\Http\Controllers\Api\FishBatchController;
use Illuminate\Support\Facades\Route;

Route::apiResource('batches', FishBatchController::class);
