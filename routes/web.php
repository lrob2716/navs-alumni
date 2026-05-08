<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\PendingController;
use App\Http\Controllers\StrandController;
use App\Http\Controllers\YearbookController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Alumnus\AlumnusDashboardController;
use App\Http\Controllers\ChatController;

Route::get('/', fn() => redirect()->route('login'));

/* ══════════════════════════
   GUEST ROUTES
══════════════════════════ */
Route::middleware('guest')->group(function () {
    Route::get ('/login',    [AuthController::class, 'showLogin'])   ->name('login');
    Route::post('/login',    [AuthController::class, 'login']);
    Route::get ('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

/* ══════════════════════════
   SHARED AUTH ROUTES
══════════════════════════ */
Route::middleware('auth')->group(function () {
    Route::post('/logout',        [AuthController::class, 'logout'])       ->name('logout');
    Route::post('/admin/ai-chat', [ChatController::class, 'adminAiChat'])  ->name('admin.ai.chat');
});

/* ══════════════════════════
   ADMIN ROUTES
══════════════════════════ */
Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Alumni
    Route::get   ('/alumni',      [AlumniController::class, 'index'])  ->name('alumni.index');
    Route::post  ('/alumni',      [AlumniController::class, 'store'])  ->name('alumni.store');
    Route::put   ('/alumni/{id}', [AlumniController::class, 'update']) ->name('alumni.update');
    Route::delete('/alumni/{id}', [AlumniController::class, 'destroy'])->name('alumni.destroy');

    // Announcements
    Route::get   ('/announcements',      [AnnouncementController::class, 'index'])  ->name('announcements.index');
    Route::post  ('/announcements',      [AnnouncementController::class, 'store'])  ->name('announcements.store');
    Route::put   ('/announcements/{id}', [AnnouncementController::class, 'update']) ->name('announcements.update');
    Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    // Pending yearbook requests
    Route::get  ('/pending',              [PendingController::class, 'index'])  ->name('pending.index');
    Route::patch('/pending/{id}/approve', [PendingController::class, 'approve'])->name('pending.approve');
    Route::patch('/pending/{id}/reject',  [PendingController::class, 'reject']) ->name('pending.reject');

    // Strands
    Route::get   ('/strands',      [StrandController::class, 'index'])  ->name('strands.index');
    Route::post  ('/strands',      [StrandController::class, 'store'])  ->name('strands.store');
    Route::put   ('/strands/{id}', [StrandController::class, 'update']) ->name('strands.update');
    Route::delete('/strands/{id}', [StrandController::class, 'destroy'])->name('strands.destroy');

    // Yearbooks
    Route::get   ('/yearbook',               [YearbookController::class, 'index'])   ->name('yearbook.index');
    Route::post  ('/yearbook',               [YearbookController::class, 'store'])   ->name('yearbook.store');
    Route::get   ('/yearbook/{id}/download', [YearbookController::class, 'download'])->name('yearbook.download');
    Route::delete('/yearbook/{id}',          [YearbookController::class, 'destroy']) ->name('yearbook.destroy');

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Chat / Messages
    Route::get  ('/chat',             [ChatController::class, 'adminIndex'])      ->name('admin.chat.index');
    Route::get  ('/chat/{id}',        [ChatController::class, 'adminShow'])       ->name('admin.chat.show');
    Route::post ('/chat/{id}/send',   [ChatController::class, 'adminSend'])       ->name('admin.chat.send');
    Route::get  ('/chat/{id}/poll',   [ChatController::class, 'adminPoll'])       ->name('admin.chat.poll');
    Route::patch('/chat/{id}/toggle', [ChatController::class, 'adminToggleStatus'])->name('admin.chat.toggle');
});

/* ══════════════════════════
   ALUMNUS ROUTES
══════════════════════════ */
Route::middleware(['auth', 'role:alumnus'])->prefix('alumnus')->name('alumnus.')->group(function () {
    Route::get('/dashboard',              [AlumnusDashboardController::class, 'index'])           ->name('dashboard');
    Route::put('/profile',                [AlumnusDashboardController::class, 'updateProfile'])   ->name('profile.update');
    Route::put('/password',               [AlumnusDashboardController::class, 'updatePassword'])  ->name('password.update');
    Route::get('/yearbook/{id}/download', [AlumnusDashboardController::class, 'downloadYearbook'])->name('yearbook.download');

    Route::get ('/chat/get',              [ChatController::class, 'alumnusGet'])           ->name('chat.get');
    Route::post('/chat/send',             [ChatController::class, 'alumnus_send'])          ->name('chat.send');
    Route::get ('/chat/poll',             [ChatController::class, 'alumnus_poll'])          ->name('chat.poll');
    Route::get ('/chat/unread',           [ChatController::class, 'alumnusUnread'])         ->name('chat.unread');
    Route::post('/chat/request-yearbook', [ChatController::class, 'alumnusRequestYearbook'])->name('chat.request.yearbook');
});