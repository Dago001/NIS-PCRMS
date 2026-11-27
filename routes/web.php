<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CustodyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForeignAgencyController;
use App\Http\Controllers\InvestigationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PassportController;
use App\Http\Controllers\QrTrackingController;
use App\Http\Controllers\ReleaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Root redirects to dashboard or login
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'))->name('home');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:15,1')->name('login.submit');

    Route::get('/forgot-password', [PasswordController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendResetToken'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

// Authenticated Officer Routes
Route::middleware(['auth', 'account.active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Password Change & MFA Routes
    Route::get('/account/change-password', [PasswordController::class, 'showChangeForm'])->name('password.change');
    Route::post('/account/change-password', [PasswordController::class, 'updatePassword'])->middleware('throttle:10,1')->name('password.change.update');

    Route::get('/account/mfa/setup', [MfaController::class, 'showSetup'])->name('mfa.setup');
    Route::post('/account/mfa/enable', [MfaController::class, 'enable'])->middleware('throttle:10,1')->name('mfa.enable');
    Route::post('/account/mfa/disable', [MfaController::class, 'disable'])->middleware('throttle:10,1')->name('mfa.disable');
    Route::get('/account/mfa/challenge', [MfaController::class, 'showChallenge'])->name('mfa.challenge');
    Route::post('/account/mfa/verify', [MfaController::class, 'verify'])->middleware('throttle:10,1')->name('mfa.verify');

    // Protected Application Core (Requires Active Account + Fresh Password + Verified MFA)
    Route::middleware(['password.fresh', 'mfa.verified'])->group(function () {
        // Module 2: Management Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // Module 3 & 4: Passport Registration, Records & Search
        Route::get('/passports', [PassportController::class, 'index'])->middleware('permission:passports.view')->name('passports.index');
        Route::get('/passports/search', [PassportController::class, 'index'])->middleware('permission:passports.view')->name('passports.search');
        Route::get('/passports/register', [PassportController::class, 'create'])->middleware('permission:passports.create')->name('passports.create');
        Route::post('/passports', [PassportController::class, 'store'])->middleware('permission:passports.create')->name('passports.store');
        Route::get('/passports/{passport}/edit-draft', [PassportController::class, 'editDraft'])->middleware('permission:passports.create')->name('passports.edit-draft');
        Route::put('/passports/{passport}/finalize', [PassportController::class, 'finalizeDraft'])->middleware('permission:passports.create')->name('passports.finalize-draft');
        Route::get('/passports/{passport}', [PassportController::class, 'show'])->middleware('permission:passports.view')->name('passports.show');
        Route::get('/passports/{passport}/acknowledgement', [PassportController::class, 'acknowledgement'])->middleware('permission:passports.view')->name('passports.acknowledgement');
        Route::post('/passports/{passport}/documents', [PassportController::class, 'uploadDocument'])->middleware('permission:documents.upload')->name('passports.documents.upload');
        Route::get('/passports/{passport}/documents/{document}', [PassportController::class, 'downloadDocument'])->middleware('permission:documents.download')->name('passports.documents.download');

        // Module 6: QR Code Tracking & Scanning
        Route::get('/qr/scanner', [QrTrackingController::class, 'scanner'])->middleware('permission:passports.view')->name('qr.scanner');
        Route::post('/qr/lookup', [QrTrackingController::class, 'lookup'])->middleware('permission:passports.view')->name('qr.lookup');
        Route::get('/qr/resolve/{token}', [QrTrackingController::class, 'resolveToken'])->middleware('permission:passports.view')->name('qr.resolve');
        Route::get('/passports/{passport}/qr-label', [QrTrackingController::class, 'printLabel'])->middleware('permission:passports.print_qr')->name('passports.qr-label');

        // Module 5: Physical Storage Management
        Route::get('/storage', [StorageController::class, 'index'])->middleware('permission:storage.view')->name('storage.index');
        Route::post('/storage/rooms', [StorageController::class, 'storeRoom'])->middleware('permission:storage.manage_structure')->name('storage.rooms.store');
        Route::post('/storage/cabinets', [StorageController::class, 'storeCabinet'])->middleware('permission:storage.manage_structure')->name('storage.cabinets.store');
        Route::post('/storage/shelves', [StorageController::class, 'storeShelf'])->middleware('permission:storage.manage_structure')->name('storage.shelves.store');
        Route::post('/storage/boxes', [StorageController::class, 'storeBox'])->middleware('permission:storage.manage_structure')->name('storage.boxes.store');
        Route::post('/storage/envelopes', [StorageController::class, 'storeEnvelope'])->middleware('permission:storage.manage_structure')->name('storage.envelopes.store');
        Route::post('/passports/{passport}/storage/assign', [StorageController::class, 'assignPassport'])->middleware('permission:storage.assign')->name('storage.assign');
        Route::post('/storage/reconciliations', [StorageController::class, 'reconcile'])->middleware('permission:storage.reconcile')->name('storage.reconcile');
        Route::get('/storage/available-envelopes', [StorageController::class, 'availableEnvelopes'])->middleware('permission:storage.view')->name('storage.available-envelopes');

        // Module 7: Custody & Movement Management
        Route::get('/custody', [CustodyController::class, 'index'])->middleware('permission:custody.view')->name('custody.index');
        Route::post('/custody/initiate', [CustodyController::class, 'initiate'])->middleware('permission:custody.initiate')->name('custody.initiate');
        Route::post('/custody/transfers/{transferRequest}/acknowledge', [CustodyController::class, 'acknowledge'])->middleware('permission:custody.acknowledge')->name('custody.acknowledge');
        Route::post('/custody/transfers/{transferRequest}/decide', [CustodyController::class, 'decideApproval'])->middleware('permission:custody.approve_external')->name('custody.decide');
        Route::post('/custody/passports/{passport}/return', [CustodyController::class, 'returnToStorage'])->middleware('permission:custody.return|storage.assign')->name('custody.return');

        // Module 8: Investigation Management & Holds
        Route::get('/investigations', [InvestigationController::class, 'index'])->middleware('permission:investigations.view')->name('investigations.index');
        Route::post('/investigations', [InvestigationController::class, 'store'])->middleware('permission:investigations.create')->name('investigations.store');
        Route::get('/investigations/{investigation}', [InvestigationController::class, 'show'])->middleware('permission:investigations.view')->name('investigations.show');
        Route::put('/investigations/{investigation}', [InvestigationController::class, 'update'])->middleware('permission:investigations.update')->name('investigations.update');
        Route::post('/investigations/{investigation}/passports', [InvestigationController::class, 'linkPassport'])->middleware('permission:investigations.update')->name('investigations.link-passport');
        Route::post('/investigations/links/{link}/impose-hold', [InvestigationController::class, 'imposeHold'])->middleware('permission:investigations.manage_holds')->name('investigations.impose-hold');
        Route::post('/investigations/links/{link}/lift-hold', [InvestigationController::class, 'liftHold'])->middleware('permission:investigations.lift_holds')->name('investigations.lift-hold');
        Route::post('/investigations/{investigation}/notes', [InvestigationController::class, 'addNote'])->middleware('permission:investigations.update')->name('investigations.notes.store');
        Route::post('/investigations/{investigation}/documents', [InvestigationController::class, 'uploadDocument'])->middleware('permission:documents.upload')->name('investigations.documents.upload');
        Route::get('/investigations/{investigation}/documents/{document}', [InvestigationController::class, 'downloadDocument'])->middleware('permission:documents.download')->name('investigations.documents.download');

        // Module 9: Controlled Release Management
        Route::get('/releases', [ReleaseController::class, 'index'])->middleware('permission:releases.view')->name('releases.index');
        Route::post('/releases', [ReleaseController::class, 'store'])->middleware('permission:releases.create')->name('releases.store');
        Route::get('/releases/{release}', [ReleaseController::class, 'show'])->middleware('permission:releases.view')->name('releases.show');
        Route::post('/releases/{release}/verify', [ReleaseController::class, 'verify'])->middleware('permission:releases.verify')->name('releases.verify');
        Route::post('/releases/{release}/approve', [ReleaseController::class, 'decideApproval'])->middleware('permission:releases.approve')->name('releases.approve');
        Route::post('/releases/{release}/execute', [ReleaseController::class, 'executeHandover'])->middleware('permission:releases.execute')->name('releases.execute');
        Route::get('/releases/receipts/{receipt}', [ReleaseController::class, 'receipt'])->middleware('permission:releases.view')->name('releases.receipt');

        // Foreign Agencies & Diplomatic Missions
        Route::get('/foreign-agencies', [ForeignAgencyController::class, 'index'])->middleware('permission:agencies.view')->name('agencies.index');
        Route::post('/foreign-agencies/agencies', [ForeignAgencyController::class, 'storeAgency'])->middleware('permission:agencies.manage')->name('agencies.store');
        Route::post('/foreign-agencies/missions', [ForeignAgencyController::class, 'storeMission'])->middleware('permission:agencies.manage')->name('missions.store');

        // Module 10: Reports & Analytics
        Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
        Route::get('/reports/export/{format}', [ReportController::class, 'export'])->middleware('permission:reports.export')->name('reports.export');

        // Immutable Audit Trail
        Route::get('/audit-trail', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');
        Route::post('/audit-trail/verify-chain', [AuditLogController::class, 'verifyChain'])->middleware('permission:audit.verify')->name('audit.verify');

        // Internal Notifications Center
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

        // Module 1: User & Officer Management
        Route::get('/users', [UserManagementController::class, 'index'])->middleware('permission:users.view')->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->middleware('permission:users.manage')->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->middleware('permission:users.manage')->name('users.update');
        Route::post('/users/{user}/reset-password', [UserManagementController::class, 'forcePasswordReset'])->middleware('permission:users.manage')->name('users.reset-password');

        // System Settings
        Route::get('/settings', [SystemSettingController::class, 'index'])->middleware('permission:settings.manage')->name('settings.index');
        Route::put('/settings', [SystemSettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');
    });
});
