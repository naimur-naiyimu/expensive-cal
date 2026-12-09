<?php

use App\Http\Controllers\BalanceAdjustmentController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\GuestImportController;
use App\Http\Controllers\GuestLandingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecurrenceRuleController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ScheduledTaskController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/guest', [GuestLandingController::class, 'index'])->name('guest.entry');

// Token-protected scheduler replacement for hosts without cron (see SCHEDULER_TOKEN).
Route::get('/internal/scheduler/{token}', [ScheduledTaskController::class, 'run'])
    ->middleware('throttle:6,1')
    ->name('internal.scheduler');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/wallets', [WalletController::class, 'index'])->name('wallets.index');
    Route::post('/wallets', [WalletController::class, 'store'])->name('wallets.store');
    Route::patch('/wallets/{wallet}', [WalletController::class, 'update'])->name('wallets.update');
    Route::post('/wallets/{wallet}/archive', [WalletController::class, 'archive'])->name('wallets.archive');
    Route::post('/wallets/{wallet}/adjustments', [BalanceAdjustmentController::class, 'store'])->name('wallets.adjustments.store');

    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::delete('/transfers/{transfer}', [TransferController::class, 'destroy'])->name('transfers.destroy');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::patch('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::post('/categories/{category}/archive', [CategoryController::class, 'archive'])->name('categories.archive');

    Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budgets', [BudgetController::class, 'store'])->name('budgets.store');
    Route::patch('/budgets/{budget}', [BudgetController::class, 'update'])->name('budgets.update');
    Route::delete('/budgets/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');

    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/recurring', [RecurrenceRuleController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurrenceRuleController::class, 'store'])->name('recurring.store');
    Route::patch('/recurring/{recurrenceRule}', [RecurrenceRuleController::class, 'update'])->name('recurring.update');
    Route::post('/recurring/{recurrenceRule}/toggle', [RecurrenceRuleController::class, 'toggle'])->name('recurring.toggle');
    Route::delete('/recurring/{recurrenceRule}', [RecurrenceRuleController::class, 'destroy'])->name('recurring.destroy');

    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');

    Route::get('/guest-import', [GuestImportController::class, 'index'])->name('guest-import.index');
    Route::post('/guest-import', [GuestImportController::class, 'store'])->name('guest-import.store');

    Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
    Route::post('/exports', [ExportController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('exports.store');
    Route::get('/exports/{exportJob}/download', [ExportController::class, 'download'])->name('exports.download');
    Route::delete('/exports/{exportJob}', [ExportController::class, 'destroy'])->name('exports.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
