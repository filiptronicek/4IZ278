<?php

use App\Http\Controllers\Api\ViewHeartbeatController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/search', SearchController::class)->name('search');
Route::get('/channel/{channel}', [ChannelController::class, 'show'])->name('channel.show');
Route::get('/video/{video}', [VideoController::class, 'show'])->name('video.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/settings/passkeys', [AuthController::class, 'manage'])->name('passkeys.manage');
    Route::get('/channel/{channel}/upload', [ChannelController::class, 'upload'])->name('channel.upload');
    Route::post('/channel/{channel}/upload', [ChannelController::class, 'store'])->name('channel.store-video');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::post('/api/views/heartbeat', ViewHeartbeatController::class)->name('api.views.heartbeat');
