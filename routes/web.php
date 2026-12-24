<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\PayrollRunController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Signed temporary download URL for zero-setup WhatsApp payslip links
Route::get('/payslips/signed/{payrollItem}', [PayrollRunController::class, 'signedDownloadPayslip'])
    ->name('payslips.signed-download')
    ->middleware('signed');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/payslips/{payrollItem}/download', [PayrollRunController::class, 'downloadPayslip'])->name('payslips.download');

    // Employee Self-Service Portal
    Route::prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [EmployeePortalController::class, 'index'])->name('index');
        Route::post('/leave', [EmployeePortalController::class, 'storeLeave'])->name('leave.store');
        Route::get('/p9/{year?}', [EmployeePortalController::class, 'downloadP9'])->name('p9');
    });

    // HR / Admin routes
    Route::middleware('admin')->group(function () {
        Route::resource('employees', EmployeeController::class)->except(['show', 'destroy']);

        Route::get('/payroll', [PayrollRunController::class, 'index'])->name('payroll.index');
        Route::post('/payroll', [PayrollRunController::class, 'store'])->name('payroll.store');
        Route::get('/payroll/{payrollRun}', [PayrollRunController::class, 'show'])->name('payroll.show');
        Route::patch('/payroll-items/{payrollItem}', [PayrollRunController::class, 'updateItem'])->name('payroll.items.update');
        Route::post('/anomalies/{anomalyFlag}/resolve', [PayrollRunController::class, 'resolveAnomaly'])->name('anomalies.resolve');
        Route::post('/payroll/{payrollRun}/approve', [PayrollRunController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/{payrollRun}/mark-paid', [PayrollRunController::class, 'markPaid'])->name('payroll.mark-paid');
        Route::post('/payroll-items/{payrollItem}/email', [PayrollRunController::class, 'sendEmail'])->name('payroll.items.email');
        Route::post('/payroll/{payrollRun}/email-all', [PayrollRunController::class, 'sendAllEmails'])->name('payroll.email-all');
        Route::get('/payroll-items/{payrollItem}/whatsapp', [PayrollRunController::class, 'openWhatsApp'])->name('payroll.items.whatsapp');
        Route::get('/payroll/{payrollRun}/export/{type}', [PayrollRunController::class, 'export'])->name('payroll.export');

        Route::get('/leave', [LeaveRequestController::class, 'index'])->name('leave.index');
        Route::post('/leave/{leaveRequest}/decide', [LeaveRequestController::class, 'decide'])->name('leave.decide');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/company', [SettingsController::class, 'updateCompany'])->name('settings.company.update');
        Route::post('/settings/statutory/{statutoryRuleVersion}', [SettingsController::class, 'updateStatutory'])->name('settings.statutory.update');
    });
});
