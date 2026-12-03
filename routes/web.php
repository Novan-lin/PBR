<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FonnteWebhookController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\EnsureActiveUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Fonnte Webhook Endpoint (Exempt from CSRF)
Route::post('/api/webhooks/fonnte', [FonnteWebhookController::class, 'handle'])->name('webhook.fonnte');
Route::get('/api/webhooks/fonnte', function () {
    return response()->json([
        'status' => true,
        'message' => 'OmniDesk Fonnte WhatsApp Webhook endpoint is active and listening.',
    ]);
});

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Protected Application Routes
Route::middleware(['auth', EnsureActiveUser::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Inbox & Conversations
    Route::prefix('inbox')->name('inbox.')->group(function () {
        Route::get('/', [ConversationController::class, 'index'])->name('index');
        Route::get('/create', [ConversationController::class, 'create'])->name('create');
        Route::post('/', [ConversationController::class, 'store'])->name('store');
        Route::get('/{id}', [ConversationController::class, 'show'])->name('show');
        Route::post('/{id}/reply', [ConversationController::class, 'reply'])->name('reply');
        Route::patch('/{id}/status', [ConversationController::class, 'updateStatus'])->name('status');
        Route::patch('/{id}/priority', [ConversationController::class, 'updatePriority'])->name('priority');
        Route::patch('/{id}/assign', [ConversationController::class, 'assign'])->name('assign');
        Route::post('/{id}/claim', [ConversationController::class, 'claim'])->name('claim');
        Route::post('/{id}/ai-reply', [ConversationController::class, 'generateAiReply'])->name('ai-reply');
    });

    // Contacts
    Route::prefix('contacts')->name('contacts.')->group(function () {
        Route::get('/', [ContactController::class, 'index'])->name('index');
        Route::post('/', [ContactController::class, 'store'])->name('store');
        Route::get('/{id}', [ContactController::class, 'show'])->name('show');
        Route::put('/{id}', [ContactController::class, 'update'])->name('update');
    });

    // Branches (Owner Only)
    Route::prefix('branches')->name('branches.')->group(function () {
        Route::get('/', [BranchController::class, 'index'])->name('index');
        Route::post('/', [BranchController::class, 'store'])->name('store');
        Route::put('/{id}', [BranchController::class, 'update'])->name('update');
        Route::delete('/{id}', [BranchController::class, 'destroy'])->name('destroy');
    });

    // Team (Owner Only)
    Route::prefix('team')->name('team.')->group(function () {
        Route::get('/', [TeamController::class, 'index'])->name('index');
        Route::post('/', [TeamController::class, 'store'])->name('store');
        Route::put('/{id}', [TeamController::class, 'update'])->name('update');
    });

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::put('/organization', [SettingController::class, 'updateOrganization'])->name('organization.update');
    });
});
