<?php

use App\Http\Controllers\PriceController;
use Illuminate\Support\Facades\Route;

Route::post('/prices', [PriceController::class, 'update']);