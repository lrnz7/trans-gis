<?php

use App\Http\Controllers\Api\GisBootstrapController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/gis/bootstrap', GisBootstrapController::class);
