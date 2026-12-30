<?php

use App\Http\Controllers\SmartEventController;
use App\Http\Controllers\SmartEventSessionController;
use App\Http\Middleware\SmartEventAccess;
use Illuminate\Support\Facades\Route;

$registerSmartEventRoutes = function () {
    Route::middleware(['auth', SmartEventAccess::class])->group(function () {
        Route::get('/', [SmartEventController::class, 'dashboard'])->name('dashboard');
        // Dilayani lewat route agar tidak perlu menyalin file ke folder publik di server.
        Route::get('/sounds/success.mp3', fn () => response()->file(resource_path('audio/smart-event-success.mp3'), ['Content-Type' => 'audio/mpeg']))->name('sound.success');
        Route::get('/sounds/duplicate.mp3', fn () => response()->file(resource_path('audio/smart-event-duplicate.mp3'), ['Content-Type' => 'audio/mpeg']))->name('sound.duplicate');
        Route::get('/events', [SmartEventController::class, 'index'])->name('events.index');
        Route::get('/events/create', [SmartEventController::class, 'create'])->name('events.create');
        Route::post('/events', [SmartEventController::class, 'store'])->name('events.store');
        Route::get('/events/{event}', [SmartEventController::class, 'show'])->name('events.show');
        Route::get('/events/{event}/edit', [SmartEventController::class, 'edit'])->name('events.edit');
        Route::put('/events/{event}', [SmartEventController::class, 'update'])->name('events.update');
        Route::delete('/events/{event}', [SmartEventController::class, 'destroy'])->name('events.destroy');
        Route::post('/events/{event}/restore', [SmartEventController::class, 'restore'])->name('events.restore');
        Route::post('/events/{event}/status/{status}', [SmartEventController::class, 'status'])->name('events.status');
        Route::get('/events/{event}/sessions', [SmartEventSessionController::class, 'index'])->name('sessions.index');
        Route::post('/events/{event}/sessions', [SmartEventSessionController::class, 'store'])->name('sessions.store');
        Route::get('/events/{event}/sessions/export', [SmartEventSessionController::class, 'export'])->name('sessions.export');
        Route::post('/events/{event}/sessions/automatic', [SmartEventSessionController::class, 'automatic'])->name('sessions.automatic');
        Route::put('/events/{event}/sessions/{session}', [SmartEventSessionController::class, 'update'])->name('sessions.update');
        Route::delete('/events/{event}/sessions/{session}', [SmartEventSessionController::class, 'destroy'])->name('sessions.destroy');
        Route::post('/events/{event}/sessions/{session}/activate', [SmartEventSessionController::class, 'activate'])->name('sessions.activate');
        Route::get('/events/{event}/participants', [SmartEventController::class, 'participants'])->name('participants.index');
        Route::get('/events/{event}/participants/create', [SmartEventController::class, 'participantCreate'])->name('participants.create');
        Route::post('/events/{event}/participants', [SmartEventController::class, 'participantStore'])->name('participants.store');
        Route::get('/events/{event}/participants/{participant}/edit', [SmartEventController::class, 'participantEdit'])->name('participants.edit');
        Route::put('/events/{event}/participants/{participant}', [SmartEventController::class, 'participantUpdate'])->name('participants.update');
        Route::delete('/events/{event}/participants/{participant}', [SmartEventController::class, 'participantDestroy'])->name('participants.destroy');
        Route::get('/events/{event}/categories', [SmartEventController::class, 'categories'])->name('categories.index');
        Route::get('/events/{event}/access', [SmartEventController::class, 'access'])->name('access.index');
        Route::get('/events/{event}/registration', [SmartEventController::class, 'registrationDesk'])->name('registration.desk');
        Route::get('/events/{event}/registration/kiosk', [SmartEventController::class, 'registrationKiosk'])->name('registration.kiosk');
        Route::get('/events/{event}/registration/monitor', [SmartEventController::class, 'registrationMonitor'])->name('registration.monitor');
        Route::get('/events/{event}/registration/onsite', [SmartEventController::class, 'onsiteCreate'])->name('registration.onsite');
        Route::get('/events/{event}/welcome/queue', [SmartEventController::class, 'welcomeQueue'])->name('welcome.queue');
        Route::post('/events/{event}/displays/{display}/heartbeat', [SmartEventController::class, 'displayHeartbeat'])->name('displays.heartbeat');
        Route::post('/events/{event}/displays', [SmartEventController::class, 'displayRegister'])->name('displays.register');
        Route::post('/events/{event}/displays/{display}/revoke', [SmartEventController::class, 'displayRevoke'])->name('displays.revoke');
        Route::post('/events/{event}/welcome/attendees', [SmartEventController::class, 'displayAttendees'])->name('welcome.attendees');
        Route::post('/events/{event}/welcome/claim', [SmartEventController::class, 'displayClaim'])->name('welcome.claim');
        Route::post('/events/{event}/welcome/jobs/{job}/ack', [SmartEventController::class, 'displayAcknowledge'])->name('welcome.ack');
        Route::get('/events/{event}/welcome', [SmartEventController::class, 'welcome'])->name('welcome.screen');
        Route::get('/events/{event}/displays', [SmartEventController::class, 'displays'])->name('displays.index');
        Route::post('/events/{event}/displays/{display}/rotate', [SmartEventController::class, 'displayRotate'])->name('displays.rotate');
        Route::post('/events/{event}/displays/{display}/settings', [SmartEventController::class, 'displaySettings'])->name('displays.settings');
        Route::get('/events/{event}/attendance', [SmartEventController::class, 'attendance'])->name('attendance.dashboard');
        Route::get('/events/{event}/welcome/controller', [SmartEventController::class, 'welcomeController'])->name('welcome.controller');
        Route::post('/events/{event}/welcome/action/{action}', [SmartEventController::class, 'welcomeAction'])->name('welcome.action');
        Route::post('/events/{event}/welcome/audio', [SmartEventController::class, 'welcomeAudioSettings'])->name('welcome.audio');
        Route::post('/events/{event}/logos', [\App\Http\Controllers\SmartEventLogoController::class, 'store'])->name('logos.store');
        Route::delete('/events/{event}/logos/{index}', [\App\Http\Controllers\SmartEventLogoController::class, 'destroy'])->whereNumber('index')->name('logos.destroy');
        Route::post('/events/{event}/logos/{index}/up', [\App\Http\Controllers\SmartEventLogoController::class, 'moveUp'])->whereNumber('index')->name('logos.up');
        Route::get('/events/{event}/vip-protocol', [SmartEventController::class, 'vipProtocol'])->name('vip.index');
        Route::patch('/events/{event}/vip-protocol/{protocol}', [SmartEventController::class, 'vipUpdate'])->name('vip.update');
        Route::post('/events/{event}/vip-notifications/{notification}/ack', [SmartEventController::class, 'vipAcknowledge'])->name('vip.notification.ack');
        Route::post('/events/{event}/registration/onsite', [SmartEventController::class, 'onsiteStore'])->name('registration.onsite.store');
        Route::get('/events/{event}/cards', [SmartEventController::class, 'cards'])->name('cards.index');
        Route::get('/events/{event}/cards/{card}/history', [SmartEventController::class, 'cardHistory'])->name('cards.history');
        Route::get('/events/{event}/cards/qr.zip', [SmartEventController::class, 'cardQrZip'])->name('cards.qr-zip');
        Route::post('/events/{event}/registration', [SmartEventController::class, 'register'])->middleware('throttle:300,1')->name('registration.register');
        Route::post('/events/{event}/access', [SmartEventController::class, 'accessStore'])->name('access.store');
        Route::delete('/events/{event}/access/{membership}', [SmartEventController::class, 'accessRevoke'])->name('access.revoke');
        Route::post('/events/{event}/categories', [SmartEventController::class, 'categoryStore'])->name('categories.store');
        Route::delete('/events/{event}/categories/{category}', [SmartEventController::class, 'categoryDestroy'])->name('categories.destroy');
        Route::post('/events/{event}/participants/import/preview', [SmartEventController::class, 'importPreview'])->name('participants.import.preview');
        Route::post('/events/{event}/participants/import/confirm', [SmartEventController::class, 'importConfirm'])->name('participants.import.confirm');
        Route::get('/events/{event}/participants/import-reports/{report}', [SmartEventController::class, 'importReport'])->name('participants.import.report');
        Route::get('/events/{event}/participants/template', [SmartEventController::class, 'template'])->name('participants.template');
        Route::get('/events/{event}/participants/template-csv', [SmartEventController::class, 'templateCsv'])->name('participants.template-csv');
        Route::get('/events/{event}/participants/export', [SmartEventController::class, 'exportParticipants'])->name('participants.export');
        Route::get('/events/{event}/participants/export-canva', [SmartEventController::class, 'exportCanva'])->name('participants.export-canva');
        Route::post('/events/{event}/cards/generate', [SmartEventController::class, 'generateCards'])->name('cards.generate');
        Route::get('/events/{event}/cards/{card}/qr', [SmartEventController::class, 'qr'])->name('cards.qr');
        Route::post('/events/{event}/cards/{card}/status/{status}', [SmartEventController::class, 'cardStatus'])->name('cards.status');
        Route::post('/events/{event}/cards/{card}/revoke', [SmartEventController::class, 'cardRevoke'])->name('cards.revoke');
        Route::post('/events/{event}/cards/{card}/replace', [SmartEventController::class, 'cardReplace'])->name('cards.replace');
    });
};

Route::prefix(config('smart-event.local_prefix', 'smart-event'))->name('smart-event.')->group($registerSmartEventRoutes);

Route::domain(config('smart-event.domain', 'smart-event.test'))->name('smart-event.domain.')->group($registerSmartEventRoutes);
