<?php

use App\Http\Controllers\AdminController;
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
    Route::get('/admin/channels', [AdminController::class, 'channels'])->name('admin.channels');
    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
    Route::put('/admin/users/{user}', [AdminController::class, 'updateUser'])->name('admin.users.update');
    Route::get('/channels/create', [ChannelController::class, 'create'])->name('channel.create');
    Route::post('/channels', [ChannelController::class, 'store'])->name('channel.store');
    Route::get('/channel/{channel}/edit', [ChannelController::class, 'edit'])->name('channel.edit');
    Route::put('/channel/{channel}', [ChannelController::class, 'update'])->name('channel.update');
    Route::delete('/channel/{channel}', [ChannelController::class, 'destroy'])->name('channel.destroy');
    Route::post('/channel/{channel}/members', [ChannelController::class, 'addMember'])->name('channel.members.store');
    Route::put('/channel/{channel}/members/{user}', [ChannelController::class, 'updateMember'])->name('channel.members.update');
    Route::delete('/channel/{channel}/members/{user}', [ChannelController::class, 'removeMember'])->name('channel.members.destroy');
    Route::get('/settings/passkeys', [AuthController::class, 'manage'])->name('passkeys.manage');
    Route::get('/channel/{channel}/upload', [VideoController::class, 'create'])->name('channel.upload');
    Route::post('/channel/{channel}/upload', [VideoController::class, 'store'])->name('channel.store-video');
    Route::get('/video/{video}/edit', [VideoController::class, 'edit'])->name('video.edit');
    Route::put('/video/{video}', [VideoController::class, 'update'])->name('video.update');
    Route::delete('/video/{video}', [VideoController::class, 'destroy'])->name('video.destroy');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::post('/api/views/heartbeat', ViewHeartbeatController::class)->name('api.views.heartbeat');
