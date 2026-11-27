<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\PendingController;
use App\Http\Controllers\StrandController;
use App\Http\Controllers\YearbookController;
use App\Http\Controllers\YearbookGeneratorController;
use App\Http\Controllers\YearbookPhotoController;
use App\Http\Controllers\YearbookEventController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\Alumnus\AlumnusDashboardController;
use App\Http\Controllers\ChatController;

Route::get('/', [HomeController::class, 'index'])->name('home')->middleware('throttle:public');
Route::view('/privacy', 'legal.privacy')->name('privacy');
Route::view('/terms',   'legal.terms')->name('terms');

Route::middleware('guest')->group(function () {
    Route::get ('/login',    [AuthController::class, 'showLogin'])   ->name('login');
    Route::post('/login',    [AuthController::class, 'login']);   // locks itself after repeated failures
    Route::get ('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])    ->middleware('throttle:10,1');
    Route::get ('/two-factor-challenge', [\App\Http\Controllers\TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [\App\Http\Controllers\TwoFactorController::class, 'verify'])->name('two-factor.verify')->middleware('throttle:20,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// A chat attachment (checked inside: the alumnus of that chat, or an administrator).
Route::get('/chat-attachment/{id}', [ChatController::class, 'attachment'])->middleware('auth')->name('chat.attachment')->whereNumber('id');

// Staff portal: administrators and yearbook editors. Publishing actions also
// check User::canPublish() inside the controllers.
Route::middleware(['auth', 'role:admin,editor', 'throttle:actions'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Has this page's data changed since it was opened? (public/js/live-refresh.js)
    Route::get('/admin/page-version/{scope}', [\App\Http\Controllers\PageVersionController::class, 'show'])->name('admin.page.version')->where('scope', '[a-z-]+');

    Route::post  ('/admin/ai-chat',          [ChatController::class, 'adminAiChat'])         ->name('admin.ai.chat')->middleware('throttle:ai');
    Route::get   ('/admin/ai-history',       [ChatController::class, 'adminAiHistory'])      ->name('admin.ai.history');
    Route::delete('/admin/ai-history/clear', [ChatController::class, 'adminAiClearHistory']) ->name('admin.ai.clear');
    Route::delete('/admin/ai-message/{id}',  [ChatController::class, 'adminAiDeleteMessage'])->name('admin.ai.delete');

    Route::get   ('/announcements',      [AnnouncementController::class, 'index'])  ->name('announcements.index');
    Route::post  ('/announcements',      [AnnouncementController::class, 'store'])  ->name('announcements.store');
    Route::put   ('/announcements/{id}', [AnnouncementController::class, 'update']) ->name('announcements.update');
    Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    // Yearbook library
    Route::get   ('/yearbook',               [YearbookController::class, 'index'])      ->name('yearbook.index');
    Route::post  ('/yearbook',               [YearbookController::class, 'store'])      ->name('yearbook.store');
    Route::post  ('/yearbook-bulk-destroy',  [YearbookController::class, 'bulkDestroy'])->name('yearbook.bulk.destroy');

    // Yearbook builder
    Route::post('/yearbook/print',            [YearbookGeneratorController::class, 'printPdf'])         ->name('yearbook.print');
    Route::post('/yearbook/preview-page',     [YearbookGeneratorController::class, 'previewPage'])      ->name('yearbook.preview.page');
    Route::post('/yearbook/generate',         [YearbookGeneratorController::class, 'generate'])         ->name('yearbook.generate');
    Route::get ('/yearbook/checklist',        [YearbookGeneratorController::class, 'checklist'])        ->name('yearbook.checklist');
    Route::get ('/yearbook/alumni-for-batch', [YearbookGeneratorController::class, 'getAlumniForBatch'])->name('yearbook.alumni.batch');
    Route::post('/yearbook/save-motto',       [YearbookGeneratorController::class, 'saveMotto'])        ->name('yearbook.save.motto');
    Route::post('/yearbook/bulk-section',     [YearbookGeneratorController::class, 'bulkAssignSection'])->name('yearbook.bulk.section');
    Route::get ('/yearbook/programme',        [YearbookGeneratorController::class, 'getProgramme'])     ->name('yearbook.programme.get');
    Route::post('/yearbook/programme',        [YearbookGeneratorController::class, 'saveProgramme'])    ->name('yearbook.programme.save');
    Route::post('/yearbook/honors',           [YearbookGeneratorController::class, 'saveHonors'])       ->name('yearbook.honors.save');
    Route::get ('/yearbook/sections',         [YearbookGeneratorController::class, 'getSections'])      ->name('yearbook.sections.get');
    Route::post('/yearbook/sections',         [YearbookGeneratorController::class, 'saveSections'])     ->name('yearbook.sections.save');
    Route::get ('/yearbook/staff',            [YearbookGeneratorController::class, 'getStaff'])         ->name('yearbook.staff.get');
    Route::post('/yearbook/staff',            [YearbookGeneratorController::class, 'saveStaff'])        ->name('yearbook.staff.save');
    Route::get ('/yearbook/verses',           [YearbookGeneratorController::class, 'getVerses'])        ->name('yearbook.verses.get');
    Route::post('/yearbook/verses',           [YearbookGeneratorController::class, 'saveVerses'])       ->name('yearbook.verses.save');
    Route::get ('/yearbook/content',          [YearbookGeneratorController::class, 'getContent'])       ->name('yearbook.content.get');
    Route::post('/yearbook/content',          [YearbookGeneratorController::class, 'saveContent'])      ->name('yearbook.content.save');

    // Every picture in the builder goes through these four endpoints
    Route::get ('/yearbook/photos',       [YearbookPhotoController::class, 'index'])  ->name('yearbook.photo.list');
    Route::post('/yearbook/photo',        [YearbookPhotoController::class, 'upload']) ->name('yearbook.photo.upload')->middleware('throttle:uploads');
    Route::post('/yearbook/photo/delete', [YearbookPhotoController::class, 'destroy'])->name('yearbook.photo.delete');
    Route::post('/yearbook/photo/swap',   [YearbookPhotoController::class, 'swap'])   ->name('yearbook.photo.swap');

    // Event archive: every school year's events, searchable, with publishing
    Route::get('/events', [YearbookEventController::class, 'archive'])->name('events.index');

    // Events album (one document per year)
    Route::get   ('/yearbook/events',       [YearbookEventController::class, 'index'])  ->name('yearbook.events.index');
    Route::post  ('/yearbook/events',       [YearbookEventController::class, 'store'])  ->name('yearbook.events.store');
    Route::get   ('/yearbook/events/album', [YearbookEventController::class, 'album'])  ->name('yearbook.events.album');
    Route::put   ('/yearbook/events/{id}',  [YearbookEventController::class, 'update']) ->name('yearbook.events.update')->whereNumber('id');
    Route::patch ('/yearbook/events/{id}/status',      [YearbookEventController::class, 'status']) ->name('yearbook.events.status')->whereNumber('id');
    Route::patch ('/yearbook/events/photos/{id}',      [YearbookEventController::class, 'caption'])->name('yearbook.events.caption')->whereNumber('id');
    Route::delete('/yearbook/events/{id}',  [YearbookEventController::class, 'destroy'])->name('yearbook.events.destroy')->whereNumber('id');

    Route::get   ('/yearbook/{id}/download', [YearbookController::class, 'download'])->name('yearbook.download')->whereNumber('id');
    Route::delete('/yearbook/{id}',          [YearbookController::class, 'destroy']) ->name('yearbook.destroy')->whereNumber('id');
    Route::patch ('/yearbook/{id}/status',   [YearbookController::class, 'toggleStatus'])->name('yearbook.status')->whereNumber('id');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Master sections (managed in Settings; used by the builder + alumnus portal)
    Route::get   ('/sections/all',  [SectionController::class, 'allMap']) ->name('sections.all');
    Route::get   ('/sections',      [SectionController::class, 'index'])  ->name('sections.index');
    Route::post  ('/sections',      [SectionController::class, 'store'])  ->name('sections.store');
    Route::delete('/sections/{id}', [SectionController::class, 'destroy'])->name('sections.destroy');

    Route::post  ('/two-factor/enable',  [\App\Http\Controllers\TwoFactorController::class, 'enable'])         ->name('two-factor.enable');
    Route::post  ('/two-factor/confirm', [\App\Http\Controllers\TwoFactorController::class, 'confirm'])        ->name('two-factor.confirm')->middleware('throttle:10,1');
    Route::post  ('/two-factor/codes',   [\App\Http\Controllers\TwoFactorController::class, 'regenerateCodes'])->name('two-factor.codes');
    Route::delete('/two-factor',         [\App\Http\Controllers\TwoFactorController::class, 'disable'])        ->name('two-factor.disable');

    Route::get  ('/chat/assistant',   [ChatController::class, 'adminAssistant'])   ->name('admin.chat.assistant');
    Route::patch('/admin/ai-visibility', [ChatController::class, 'adminAiVisibility'])->name('admin.ai.visibility');
    // ── Administrators only: personal data, approvals, staff, settings of record ──
    Route::middleware('role:admin')->group(function () {
        // Batch years offered in the Yearbook Editor (Settings → Batch years)
        Route::post  ('/settings/batch-years',        [SettingsController::class, 'addBatchYear'])   ->name('settings.years.add');
        Route::delete('/settings/batch-years/{year}', [SettingsController::class, 'removeBatchYear'])->name('settings.years.remove')->whereNumber('year');
        Route::get   ('/alumni',      [AlumniController::class, 'index'])  ->name('alumni.index');
        Route::post  ('/alumni',      [AlumniController::class, 'store'])  ->name('alumni.store');
        Route::put   ('/alumni/{id}', [AlumniController::class, 'update']) ->name('alumni.update');
        Route::delete('/alumni/{id}', [AlumniController::class, 'destroy'])->name('alumni.destroy');
        Route::post  ('/alumni/{id}/reset-password', [AlumniController::class, 'resetPassword'])->name('alumni.password.reset')->whereNumber('id');
        Route::get  ('/pending',              [PendingController::class, 'index'])  ->name('pending.index');
        Route::patch('/pending/{id}/approve', [PendingController::class, 'approve'])->name('pending.approve');
        Route::patch('/pending/{id}/reject',  [PendingController::class, 'reject']) ->name('pending.reject');
        Route::patch('/accounts/{id}/approve', [PendingController::class, 'approveAccount'])->name('accounts.approve')->whereNumber('id');
        Route::patch('/accounts/{id}/reject',  [PendingController::class, 'rejectAccount']) ->name('accounts.reject')->whereNumber('id');
        Route::get   ('/strands',      [StrandController::class, 'index'])  ->name('strands.index');
        Route::post  ('/strands',      [StrandController::class, 'store'])  ->name('strands.store');
        Route::put   ('/strands/{id}', [StrandController::class, 'update']) ->name('strands.update');
        Route::delete('/strands/{id}', [StrandController::class, 'destroy'])->name('strands.destroy');
        Route::get('/activity', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity.index');
        // Badge and bell numbers, refreshed in the background (dashboard.js).
        Route::get('/admin/live-counts', fn() => response()->json(\App\Support\AdminCounts::compute()))->name('admin.live.counts');
        Route::get  ('/chat',             [ChatController::class, 'adminIndex'])       ->name('admin.chat.index');
        Route::get  ('/chat/{id}',        [ChatController::class, 'adminShow'])        ->name('admin.chat.show')->whereNumber('id');
        Route::post ('/chat/{id}/send',   [ChatController::class, 'adminSend'])        ->name('admin.chat.send');
        Route::get  ('/chat/{id}/poll',   [ChatController::class, 'adminPoll'])        ->name('admin.chat.poll');
        Route::patch('/chat/{id}/toggle', [ChatController::class, 'adminToggleStatus'])->name('admin.chat.toggle');

        Route::get ('/alumni/export',          [AlumniController::class, 'export'])        ->name('alumni.export');
        Route::get ('/alumni/report',          [AlumniController::class, 'report'])        ->name('alumni.report');
        Route::get ('/alumni/import',          [AlumniController::class, 'importForm'])    ->name('alumni.import');
        Route::get ('/alumni/import/template', [AlumniController::class, 'importTemplate'])->name('alumni.import.template');
        Route::post('/alumni/import/preview',  [AlumniController::class, 'importPreview']) ->name('alumni.import.preview')->middleware('throttle:uploads');
        Route::post('/alumni/import/confirm',  [AlumniController::class, 'importConfirm']) ->name('alumni.import.confirm');
        Route::patch('/alumni/{id}/account',   [AlumniController::class, 'toggleAccount']) ->name('alumni.account.toggle')->whereNumber('id');

        Route::get   ('/staff',                    [\App\Http\Controllers\StaffController::class, 'index'])        ->name('staff.index');
        Route::post  ('/staff',                    [\App\Http\Controllers\StaffController::class, 'store'])        ->name('staff.store');
        Route::put   ('/staff/{id}',               [\App\Http\Controllers\StaffController::class, 'update'])       ->name('staff.update')->whereNumber('id');
        Route::patch ('/staff/{id}/toggle',        [\App\Http\Controllers\StaffController::class, 'toggle'])       ->name('staff.toggle')->whereNumber('id');
        Route::post  ('/staff/{id}/reset-password', [\App\Http\Controllers\StaffController::class, 'resetPassword'])->name('staff.password')->whereNumber('id');
        Route::post  ('/staff/{id}/reset-two-factor', [\App\Http\Controllers\TwoFactorController::class, 'resetFor'])->name('staff.two-factor.reset')->whereNumber('id');
    });
});

Route::middleware(['auth', 'role:alumnus', 'throttle:actions'])->prefix('alumnus')->name('alumnus.')->group(function () {
    Route::get('/dashboard',     [AlumnusDashboardController::class, 'dashboard'])    ->name('dashboard');
    Route::get('/page-version/{scope}', [\App\Http\Controllers\PageVersionController::class, 'show'])->name('page.version')->where('scope', '[a-z-]+');
    Route::get('/announcements', [AlumnusDashboardController::class, 'announcements'])->name('announcements');
    Route::get('/yearbooks',     [AlumnusDashboardController::class, 'yearbooks'])    ->name('yearbooks');
    Route::get('/profile',       [AlumnusDashboardController::class, 'profile'])      ->name('profile');
    Route::get('/settings',      [AlumnusDashboardController::class, 'settings'])     ->name('settings');

    Route::put('/profile',                [AlumnusDashboardController::class, 'updateProfile'])   ->name('profile.update')->middleware('throttle:uploads');
    Route::get('/sections',               [SectionController::class, 'forStrand'])               ->name('sections.list');
    Route::put('/password',               [AlumnusDashboardController::class, 'updatePassword'])  ->name('password.update');
    Route::get('/yearbook/{id}/download', [AlumnusDashboardController::class, 'downloadYearbook'])->name('yearbook.download');
    Route::get('/yearbook/{id}/view',     [AlumnusDashboardController::class, 'viewYearbook'])    ->name('yearbook.view');
    Route::get('/events-album',           [AlumnusDashboardController::class, 'eventsAlbum'])     ->name('events.album');

    Route::get ('/chat/get',              [ChatController::class, 'alumnusGet'])            ->name('chat.get');
    Route::post('/chat/send',             [ChatController::class, 'alumnus_send'])           ->name('chat.send')->middleware('throttle:ai');
    Route::get ('/chat/poll',             [ChatController::class, 'alumnus_poll'])           ->name('chat.poll');
    Route::get ('/chat/unread',           [ChatController::class, 'alumnusUnread'])          ->name('chat.unread');
    Route::post('/chat/request-yearbook', [ChatController::class, 'alumnusRequestYearbook']) ->name('chat.request.yearbook');
});
