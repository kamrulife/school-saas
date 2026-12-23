<?php

use App\Http\Controllers\ZkTecoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
|
| ZKTeco ADMS devices push attendance here. No auth / CSRF (device firmware).
| Full URL: POST /api/zkteco/iclock/cdata
|
*/

Route::match(['get', 'post'], '/zkteco/iclock/cdata', [ZkTecoController::class, 'handlePushData']);
