<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\PendingController;
use App\Http\Controllers\StrandController;
use App\Http\Controllers\YearbookController;
use App\Http\Controllers\YearbookGeneratorController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\Alumnus\AlumnusDashboardController;
use App\Http\Controllers\ChatController;

Route::get('/', fn() => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get ('/login',    [AuthController::class, 'showLogin'])   ->name('login');
    Route::post('/login',    [AuthController::class, 'login']);
    Route::get ('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post  ('/logout',                 [AuthController::class, 'logout'])              ->name('logout');
    Route::post  ('/admin/ai-chat',          [ChatController::class, 'adminAiChat'])         ->name('admin.ai.chat');
    Route::get   ('/admin/ai-history',       [ChatController::class, 'adminAiHistory'])      ->name('admin.ai.history');
    Route::delete('/admin/ai-message/{id}',  [ChatController::class, 'adminAiDeleteMessage'])->name('admin.ai.delete');
    Route::delete('/admin/ai-history/clear', [ChatController::class, 'adminAiClearHistory']) ->name('admin.ai.clear');
});

Route::middleware(['auth', 'role:admin'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get   ('/alumni',      [AlumniController::class, 'index'])  ->name('alumni.index');
    Route::post  ('/alumni',      [AlumniController::class, 'store'])  ->name('alumni.store');
    Route::put   ('/alumni/{id}', [AlumniController::class, 'update']) ->name('alumni.update');
    Route::delete('/alumni/{id}', [AlumniController::class, 'destroy'])->name('alumni.destroy');

    Route::get   ('/announcements',      [AnnouncementController::class, 'index'])  ->name('announcements.index');
    Route::post  ('/announcements',      [AnnouncementController::class, 'store'])  ->name('announcements.store');
    Route::put   ('/announcements/{id}', [AnnouncementController::class, 'update']) ->name('announcements.update');
    Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    Route::get  ('/pending',              [PendingController::class, 'index'])  ->name('pending.index');
    Route::patch('/pending/{id}/approve', [PendingController::class, 'approve'])->name('pending.approve');
    Route::patch('/pending/{id}/reject',  [PendingController::class, 'reject']) ->name('pending.reject');

    Route::get   ('/strands',      [StrandController::class, 'index'])  ->name('strands.index');
    Route::post  ('/strands',      [StrandController::class, 'store'])  ->name('strands.store');
    Route::put   ('/strands/{id}', [StrandController::class, 'update']) ->name('strands.update');
    Route::delete('/strands/{id}', [StrandController::class, 'destroy'])->name('strands.destroy');

    Route::get   ('/yearbook',               [YearbookController::class, 'index'])   ->name('yearbook.index');
    Route::post  ('/yearbook',               [YearbookController::class, 'store'])   ->name('yearbook.store');
    Route::get   ('/yearbook/{id}/download', [YearbookController::class, 'download'])->name('yearbook.download');
    Route::delete('/yearbook/{id}',          [YearbookController::class, 'destroy']) ->name('yearbook.destroy');
    Route::post  ('/yearbook-bulk-destroy',  [YearbookController::class, 'bulkDestroy'])->name('yearbook.bulk.destroy');

    Route::post('/yearbook/generate',           [YearbookGeneratorController::class, 'generate'])             ->name('yearbook.generate');
    Route::post('/yearbook/preview',            [YearbookGeneratorController::class, 'preview'])              ->name('yearbook.preview');
    Route::post('/yearbook/print',              [YearbookGeneratorController::class, 'printPdf'])             ->name('yearbook.print');
    Route::post('/yearbook/bulk-photos',        [YearbookGeneratorController::class, 'bulkPhotos'])           ->name('yearbook.bulk.photos');
    Route::get ('/yearbook/alumni-for-batch',   [YearbookGeneratorController::class, 'getAlumniForBatch'])    ->name('yearbook.alumni.batch');
    Route::post('/yearbook/save-motto',         [YearbookGeneratorController::class, 'saveMotto'])            ->name('yearbook.save.motto');
    Route::post('/yearbook/bulk-section',       [YearbookGeneratorController::class, 'bulkAssignSection'])    ->name('yearbook.bulk.section');
    Route::post('/yearbook/person-photo',       [YearbookGeneratorController::class, 'uploadPersonPhoto'])    ->name('yearbook.person.photo');
    Route::post('/yearbook/commencement-photo', [YearbookGeneratorController::class, 'uploadCommencementPhoto'])->name('yearbook.commencement.photo');
    Route::post('/yearbook/honor-photo', [YearbookGeneratorController::class, 'uploadHonorPhoto'])->name('yearbook.honor.photo');
    Route::post('/yearbook/honors', [YearbookGeneratorController::class, 'saveHonors'])->name('yearbook.honors.save');
    Route::get ('/yearbook/programme', [YearbookGeneratorController::class, 'getProgramme'])  ->name('yearbook.programme.get');
    Route::post('/yearbook/programme', [YearbookGeneratorController::class, 'saveProgramme']) ->name('yearbook.programme.save');

    Route::get ('/yearbook/advisers',       [YearbookGeneratorController::class, 'getAdvisers'])      ->name('yearbook.advisers.get');
    Route::post('/yearbook/advisers',       [YearbookGeneratorController::class, 'saveAdvisers'])     ->name('yearbook.advisers.save');
    Route::post('/yearbook/adviser-photo',  [YearbookGeneratorController::class, 'uploadAdviserPhoto'])->name('yearbook.adviser.photo');

    Route::get ('/yearbook/sections',       [YearbookGeneratorController::class, 'getSections'])      ->name('yearbook.sections.get');
    Route::post('/yearbook/sections',       [YearbookGeneratorController::class, 'saveSections'])     ->name('yearbook.sections.save');
    Route::post('/yearbook/section-photo',  [YearbookGeneratorController::class, 'uploadSectionPhoto'])->name('yearbook.section.photo');
    Route::post('/yearbook/section-class-photo', [YearbookGeneratorController::class, 'uploadSectionClassPhoto'])->name('yearbook.section.class.photo');
    Route::post('/yearbook/section-overview-photo', [YearbookGeneratorController::class, 'uploadSectionOverviewPhoto'])->name('yearbook.section.overview.photo');
    Route::post('/yearbook/section-overview-photo/delete', [YearbookGeneratorController::class, 'deleteSectionOverviewPhoto'])->name('yearbook.section.overview.delete');
    Route::post('/yearbook/words-heart-photo', [YearbookGeneratorController::class, 'uploadWordsHeartPhoto'])->name('yearbook.words.heart.photo');
    Route::get ('/yearbook/words-heart-photos',      [YearbookGeneratorController::class, 'listWordsHeartPhotos'])  ->name('yearbook.words.heart.list');
    Route::post('/yearbook/words-heart-photo/delete', [YearbookGeneratorController::class, 'deleteWordsHeartPhoto']) ->name('yearbook.words.heart.delete');
    Route::post('/yearbook/places-photo',        [YearbookGeneratorController::class, 'uploadPlacesPhoto']) ->name('yearbook.places.photo');
    Route::get ('/yearbook/places-photos',       [YearbookGeneratorController::class, 'listPlacesPhotos'])  ->name('yearbook.places.list');
    Route::post('/yearbook/places-photo/delete', [YearbookGeneratorController::class, 'deletePlacesPhoto']) ->name('yearbook.places.delete');

    Route::get ('/yearbook/staff',           [YearbookGeneratorController::class, 'getStaff'])            ->name('yearbook.staff.get');
    Route::post('/yearbook/staff',           [YearbookGeneratorController::class, 'saveStaff'])           ->name('yearbook.staff.save');
    Route::post('/yearbook/staff-photo',     [YearbookGeneratorController::class, 'uploadStaffPhoto'])    ->name('yearbook.staff.photo');
    Route::post('/yearbook/moderators-photo',[YearbookGeneratorController::class, 'uploadModeratorsPhoto'])->name('yearbook.moderators.photo');

    Route::get ('/yearbook/verses', [YearbookGeneratorController::class, 'getVerses'])  ->name('yearbook.verses.get');
    Route::post('/yearbook/verses', [YearbookGeneratorController::class, 'saveVerses']) ->name('yearbook.verses.save');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Master sections (managed in Settings; used by the builder + alumnus portal)
    Route::get   ('/sections/all',  [SectionController::class, 'allMap']) ->name('sections.all');
    Route::get   ('/sections',      [SectionController::class, 'index'])  ->name('sections.index');
    Route::post  ('/sections',      [SectionController::class, 'store'])  ->name('sections.store');
    Route::delete('/sections/{id}', [SectionController::class, 'destroy'])->name('sections.destroy');

    Route::get  ('/chat',             [ChatController::class, 'adminIndex'])       ->name('admin.chat.index');
    Route::get  ('/chat/{id}',        [ChatController::class, 'adminShow'])        ->name('admin.chat.show');
    Route::post ('/chat/{id}/send',   [ChatController::class, 'adminSend'])        ->name('admin.chat.send');
    Route::get  ('/chat/{id}/poll',   [ChatController::class, 'adminPoll'])        ->name('admin.chat.poll');
    Route::patch('/chat/{id}/toggle', [ChatController::class, 'adminToggleStatus'])->name('admin.chat.toggle');
});

Route::middleware(['auth', 'role:alumnus'])->prefix('alumnus')->name('alumnus.')->group(function () {
    Route::get('/dashboard',     [AlumnusDashboardController::class, 'announcements'])->name('dashboard');
    Route::get('/announcements', [AlumnusDashboardController::class, 'announcements'])->name('announcements');
    Route::get('/yearbooks',     [AlumnusDashboardController::class, 'yearbooks'])    ->name('yearbooks');
    Route::get('/profile',       [AlumnusDashboardController::class, 'profile'])      ->name('profile');
    Route::get('/settings',      [AlumnusDashboardController::class, 'settings'])     ->name('settings');

    Route::put('/profile',                [AlumnusDashboardController::class, 'updateProfile'])   ->name('profile.update');
    Route::get('/sections',               [SectionController::class, 'forStrand'])               ->name('sections.list');
    Route::put('/password',               [AlumnusDashboardController::class, 'updatePassword'])  ->name('password.update');
    Route::get('/yearbook/{id}/download', [AlumnusDashboardController::class, 'downloadYearbook'])->name('yearbook.download');
    Route::get('/yearbook/{id}/view',     [AlumnusDashboardController::class, 'viewYearbook'])    ->name('yearbook.view');

    Route::get ('/chat/get',              [ChatController::class, 'alumnusGet'])            ->name('chat.get');
    Route::post('/chat/send',             [ChatController::class, 'alumnus_send'])           ->name('chat.send');
    Route::get ('/chat/poll',             [ChatController::class, 'alumnus_poll'])           ->name('chat.poll');
    Route::get ('/chat/unread',           [ChatController::class, 'alumnusUnread'])          ->name('chat.unread');
    Route::post('/chat/request-yearbook', [ChatController::class, 'alumnusRequestYearbook']) ->name('chat.request.yearbook');
});