<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChangePasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InterviewSessionController;
use App\Http\Controllers\MyProfileController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\SalaryRateController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(auth()->user()->employee_id && auth()->user()->role?->name === 'employee'
        ? 'profile.show'
        : 'dashboard');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/my-profile', [MyProfileController::class, 'show'])->name('profile.show');

    Route::get('/account/edit', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/edit', [AccountController::class, 'update'])->name('account.update');
    Route::post('/account/change-password', [ChangePasswordController::class, 'update'])->name('account.change-password.update');
    Route::get('/account/sessions', [SessionController::class, 'index'])->name('account.sessions');
    Route::delete('/account/sessions/{id}', [SessionController::class, 'destroy'])->name('account.sessions.destroy');

    // Employees are redirected to their profile by the controller.
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Attendance self-service (all authenticated users with an employee profile).
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');
    Route::post('/attendance/leave', [AttendanceController::class, 'markLeave'])->name('attendance.leave');
    Route::post('/attendance/half-day', [AttendanceController::class, 'markHalfDay'])->name('attendance.half-day');

    Route::middleware('role:admin,payroll')->prefix('attendance/reports')->name('attendance.reports.')->group(function () {
        Route::get('/', [AttendanceReportController::class, 'index'])->name('index');
        Route::patch('/{attendance}/approval', [AttendanceReportController::class, 'updateApproval'])->name('approval');
        Route::delete('/{attendance}', [AttendanceReportController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('role:admin,payroll')->group(function () {
        Route::get('/departments', fn () => view('departments.index'))->name('departments.index');

        Route::get('/admin/activity-logs', [ActivityLogController::class, 'admin'])->name('admin.activity-logs');

        Route::resource('interview-sessions', InterviewSessionController::class)->except('show');

        Route::resource('salary-rates', SalaryRateController::class)->except('show');

        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/periods/create', [PayrollController::class, 'createPeriod'])->name('payroll.period-create');
        Route::post('/payroll/periods', [PayrollController::class, 'storePeriod'])->name('payroll.period-store');
        Route::get('/payroll/generate', [PayrollController::class, 'createGenerate'])->name('payroll.generate');
        Route::post('/payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate-run');
        Route::get('/payroll/report', [PayrollController::class, 'report'])->name('payroll.report');
        Route::get('/payroll/report/pdf', [PayrollController::class, 'exportReportPdf'])->name('payroll.report-pdf');
        Route::get('/payroll/slips', [PayrollController::class, 'slips'])->name('payroll.slips');
        Route::get('/payroll/{payroll}/edit', [PayrollController::class, 'edit'])->name('payroll.edit');
        Route::put('/payroll/{payroll}', [PayrollController::class, 'update'])->name('payroll.update');
        Route::get('/payroll/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::delete('/payroll/{payroll}', [PayrollController::class, 'destroy'])->name('payroll.destroy');
        Route::post('/payroll/{payroll}/approve', [PayrollController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/{payroll}/mark-as-paid', [PayrollController::class, 'markAsPaid'])->name('payroll.mark-paid');
        Route::get('/payroll/{payroll}/pdf', [PayrollController::class, 'downloadPdf'])->name('payroll.pdf');

        Route::resource('employees', EmployeeController::class)->except('show');
    });
});
