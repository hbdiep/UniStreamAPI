<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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


Route::post('/login', [App\Http\Controllers\LoginController::class, 'login']);

//Những API nên bảo mật thì gộp vào 1 group và dùng middleware
Route::group(['middleware' => 'auth:api'], function () {
    // List API
    Route::get('/list-data', [App\Http\Controllers\DemoAPIController::class, 'list']);
    //Notify controller
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'listNotification']);
    Route::get('/setDeviceToken', [App\Http\Controllers\NotificationController::class, 'setDeviceToken']);
    //User controller
    Route::get('/index', [App\Http\Controllers\UserController::class, 'index']);
    Route::get('/google-live-auth-url', [App\Http\Controllers\UserController::class, 'getGoogleLiveAuthURL']);
    Route::get('/render-token', [App\Http\Controllers\UserController::class, 'renderToken']);
    Route::post('/google-register-live', [App\Http\Controllers\UserController::class, 'googleRegisterLive']);
    Route::get('/live-detail', [App\Http\Controllers\UserController::class, 'liveDetail'] );
    Route::get('/follows', [App\Http\Controllers\UserController::class, 'follows'] );
    Route::post('/comment', [App\Http\Controllers\UserController::class, 'comment']);
    Route::get('/comments', [App\Http\Controllers\UserController::class, 'comments']);
    Route::post('/report', [App\Http\Controllers\UserController::class, 'reports']);
    
});