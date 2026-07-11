<?php

use App\Http\Controllers\EwsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EwsController::class, 'index']);