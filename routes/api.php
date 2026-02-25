<?php

use App\Http\Controllers\Api\BalanceOperationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')
	->post('/balance/operations', BalanceOperationController::class);
