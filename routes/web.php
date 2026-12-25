<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DocumentController;
use App\Livewire\ActivityLogs\ActivityLogIndex;
use App\Livewire\Archives\ArchiveIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard\DashboardIndex;
use App\Livewire\Hris\AttendanceIndex;
use App\Livewire\Hris\EmployeeIndex;
use App\Livewire\Hris\LeaveRequestIndex;
use App\Livewire\Hris\OvertimeIndex;
use App\Livewire\Inventory\StockIndex;
use App\Livewire\Invoices\InvoiceIndex;
use App\Livewire\Master\MasterResource;
use App\Livewire\Payroll\PayrollIndex;
use App\Livewire\Profile\EditProfile;
use App\Livewire\Users\UserIndex;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardIndex::class)->name('dashboard');
    Route::get('/profile', EditProfile::class)->name('profile.edit');
    Route::get('/master/{resource}', MasterResource::class)->name('master.index');

    Route::prefix('hris')->name('hris.')->group(function (): void {
        Route::get('/employees', EmployeeIndex::class)->name('employees.index');
        Route::get('/attendances', AttendanceIndex::class)->name('attendances.index');
        Route::get('/leave-requests', LeaveRequestIndex::class)->name('leave-requests.index');
        Route::get('/overtimes', OvertimeIndex::class)->name('overtimes.index');
    });

    Route::get('/payroll', PayrollIndex::class)->name('payroll.index');
    Route::get('/payslips/{payroll}/download', [DocumentController::class, 'payslip'])
        ->middleware('signed')
        ->name('payslips.download');

    Route::get('/inventory/stocks', StockIndex::class)->name('inventory.stocks.index');
    Route::get('/invoices', InvoiceIndex::class)->name('invoices.index');
    Route::get('/invoices/{invoice}/download', [DocumentController::class, 'invoice'])
        ->name('invoices.download');

    Route::get('/archives', ArchiveIndex::class)->name('archives.index');
    Route::get('/archives/{document}/download', [DocumentController::class, 'download'])
        ->name('archives.download');

    Route::get('/users', UserIndex::class)
        ->middleware('can:viewAny,'.User::class)
        ->name('users.index');

    Route::get('/activity-logs', ActivityLogIndex::class)
        ->middleware('can:viewAny,'.ActivityLog::class)
        ->name('activity-logs.index');
});
