<?php

use App\Http\Controllers\AmcController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeMonthlyAttendanceController;
use App\Http\Controllers\EstimationController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\HrmDashboardController;
use App\Http\Controllers\HrmPayslipController;
use App\Http\Controllers\HrmUnlockController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PreRequirementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingController;

use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Permission helpers
|--------------------------------------------------------------------------
|
| Slugs come from config/permissions.php — the same array the seeder uses to
| create the rows in `permissions`. Routing can therefore never request a
| permission that does not exist, which would 403 administrators too: the
| `admin` role is granted exactly that list, and only `super-admin` bypasses.
|
| A module may not model every action (documents has no "edit"; calendar,
| reports and audit_logs are view-only), so unmodelled actions fall back
| instead of pointing at a slug that was never seeded.
|
*/

$pickPermission = function (string $module, string ...$candidates): string {
    $available = config("permissions.modules.{$module}", []);

    foreach ($candidates as $candidate) {
        if (in_array($candidate, $available, true)) {
            return "{$module}.{$candidate}";
        }
    }

    // Every module in the map declares "view".
    return "{$module}.view";
};

/**
 * Register a resource route split across the four CRUD permission buckets, so
 * e.g. a user with only leads.view cannot POST a new lead.
 *
 * $withShow = false for modules with no detail page (branches are fully
 * described by their index row).
 */
$resourceWithPerms = function (string $uri, string $controller, string $module, bool $withShow = true) use ($pickPermission): void {
    // ORDER MATTERS: `create` must be registered before `show`, otherwise
    // GET /employees/create is swallowed by the {employee} binding route and
    // 404s. This mirrors Laravel's own $resourceDefaults sequence.
    Route::resource($uri, $controller)
        ->only(['index'])
        ->middleware('permission:' . $pickPermission($module, 'view'));

    Route::resource($uri, $controller)
        ->only(['create', 'store'])
        ->middleware('permission:' . $pickPermission($module, 'create'));

    if ($withShow) {
        Route::resource($uri, $controller)
            ->only(['show'])
            ->middleware('permission:' . $pickPermission($module, 'view'));
    }

    Route::resource($uri, $controller)
        ->only(['edit', 'update'])
        ->middleware('permission:' . $pickPermission($module, 'edit', 'create'));

    Route::resource($uri, $controller)
        ->only(['destroy'])
        ->middleware('permission:' . $pickPermission($module, 'delete', 'edit'));
};

// Root redirect
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }
    if (! call_user_func([Auth::user(), 'hasAnyRole'], ['super-admin', 'admin'])) {
        return redirect()->route('portal.punch');
    }
    return redirect()->route('dashboard');
});

Route::view('/privacy-policy', 'privacy-policy')->name('privacy-policy');

Route::get('/download/app', function () {
    $path = public_path('downloads/guru-crm.apk');
    abort_unless(file_exists($path), 404, 'Android app package not found.');

    return response()->download($path, 'Guru-CRM-App.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('app.download');

// Authenticated Routes
Route::middleware(['auth'])->group(function () use ($pickPermission, $resourceWithPerms) {

    // Employee HRM Self-Service Portal
    Route::get('/portal', [PortalController::class, 'dashboard'])->name('portal.dashboard');
    Route::get('/portal/punch', [PortalController::class, 'punch'])->name('portal.punch');
    Route::post('/portal/punch-in', [PortalController::class, 'punchIn'])->name('portal.punch_in');
    Route::post('/portal/punch-out', [PortalController::class, 'punchOut'])->name('portal.punch_out');
    Route::get('/portal/attendance', [PortalController::class, 'attendance'])->name('portal.attendance');
    Route::get('/portal/profile', [PortalController::class, 'profile'])->name('portal.profile');
    Route::post('/portal/profile', [PortalController::class, 'updateProfile'])->name('portal.profile.update');
    Route::get('/portal/profile/documents/{type}', [PortalController::class, 'downloadProfileDocument'])
        ->name('portal.profile.documents.download');
    Route::redirect('/portal/family', '/portal/profile');
    Route::get('/portal/payslips', [PortalController::class, 'payslips'])->name('portal.payslips');
    Route::get('/portal/payslips/{month}/download', [PortalController::class, 'downloadPayslip'])->name('portal.payslip.download');
    Route::get('/portal/payslips/{month}', [PortalController::class, 'showPayslip'])->name('portal.payslip.show');
    Route::get('/portal/holidays', [PortalController::class, 'holidays'])->name('portal.holidays');

    // Serve attendance selfies when stored in storage/framework fallback
    Route::get('/attendance-selfies/{file}', function (string $file) {
        abort_if(str_contains($file, '..'), 403);
        $fullPath = storage_path('framework/' . ltrim($file, '/'));
        abort_unless(file_exists($fullPath), 404);

        return response()->file($fullPath);
    })->where('file', '.*')->name('attendance.selfie');

    // Profile — you always manage your own account.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // CRM & Admin Section — strictly restricted to Super Admin and Branch Admins ONLY
    Route::middleware(['role:super-admin,admin'])->group(function () use ($pickPermission, $resourceWithPerms) {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');

        // CRM Section
        Route::get('/leads/sample-template', [LeadController::class, 'downloadSampleTemplate'])
        ->name('leads.sample_template')->middleware('permission:leads.view');
    Route::post('/leads/import', [LeadController::class, 'import'])
        ->name('leads.import')->middleware('permission:' . $pickPermission('leads', 'create'));

    $resourceWithPerms('leads', LeadController::class, 'leads');
    Route::post('/leads/{lead}/convert', [LeadController::class, 'convert'])
        ->name('leads.convert')->middleware('permission:leads.convert');
    Route::post('/leads/{lead}/prospective', [LeadController::class, 'moveToProspective'])
        ->name('leads.prospective')->middleware('permission:' . $pickPermission('leads', 'edit', 'convert'));
    Route::post('/leads/{lead}/reject', [LeadController::class, 'reject'])
        ->name('leads.reject')->middleware('permission:' . $pickPermission('leads', 'edit', 'delete'));
    Route::post('/leads/{lead}/activity', [LeadController::class, 'addActivity'])
        ->name('leads.activity')->middleware('permission:' . $pickPermission('leads', 'edit', 'create'));

    // Sidebar → CRM & Clients: three channels over the very same Visit
    // records, not separate modules. Cold Calls lists every Visit; the other
    // two are filtered subsets, and neither is open to a Field Marketer.
    Route::get('/cold-calls', [LeadController::class, 'coldCalls'])
        ->name('cold_calls.index')->middleware('permission:leads.view');
    Route::get('/promotion-emails', [LeadController::class, 'promotionEmails'])
        ->name('promotion_emails.index')->middleware('permission:leads.promotion');
    Route::get('/existing-client-visits', [LeadController::class, 'clientVisits'])
        ->name('client_visits.index')->middleware('permission:leads.existing_client');
    Route::get('/prospective-details', [LeadController::class, 'prospectiveDetails'])
        ->name('prospective_details.index')->middleware('permission:leads.view');

    Route::get('/customers/sample-template', [CustomerController::class, 'downloadSampleTemplate'])
        ->name('customers.sample_template')->middleware('permission:customers.view');
    Route::post('/customers/import', [CustomerController::class, 'import'])
        ->name('customers.import')->middleware('permission:' . $pickPermission('customers', 'create'));

    $resourceWithPerms('customers', CustomerController::class, 'customers');

    // Sales Section
    $resourceWithPerms('estimations', EstimationController::class, 'estimations');

    Route::get('/quotations/sample-template', [QuotationController::class, 'downloadSampleTemplate'])
        ->name('quotations.sample_template')->middleware('permission:quotations.view');
    Route::post('/quotations/import', [QuotationController::class, 'import'])
        ->name('quotations.import')->middleware('permission:' . $pickPermission('quotations', 'create'));

    $resourceWithPerms('quotations', QuotationController::class, 'quotations');
    Route::patch('/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])
        ->name('quotations.status')->middleware('permission:' . $pickPermission('quotations', 'edit', 'create'));
    Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])
        ->name('quotations.print')->middleware('permission:' . $pickPermission('quotations', 'view'));
    Route::post('/quotations/{quotation}/prospector', [QuotationController::class, 'moveToProspector'])
        ->name('quotations.prospector')->middleware('permission:' . $pickPermission('quotations', 'edit', 'create'));
    Route::post('/quotations/{quotation}/convert', [QuotationController::class, 'convertToClient'])
        ->name('quotations.convert')->middleware('permission:' . $pickPermission('quotations', 'edit', 'create'));

    $resourceWithPerms('projects', ProjectController::class, 'projects');
    $resourceWithPerms('work-orders', WorkOrderController::class, 'work_orders');
    $resourceWithPerms('pre-requirements', PreRequirementController::class, 'pre_requirements', false);
    Route::post('/pre-requirements/{preRequirement}/process', [PreRequirementController::class, 'process'])
        ->name('pre-requirements.process')->middleware('permission:' . $pickPermission('pre_requirements', 'approve'));

    // Horticulture Section
    $resourceWithPerms('plants', PlantController::class, 'plants');
    $resourceWithPerms('inventory', InventoryController::class, 'inventory');
    $resourceWithPerms('maintenance', MaintenanceController::class, 'maintenance');
    $resourceWithPerms('amc', AmcController::class, 'amc');

    // Operations Section
    // Admin Dedicated HRM Suite (Password-gated for non-Super-Admin Admins)
    Route::post('/hrm/unlock', [HrmUnlockController::class, 'unlockWeb'])
        ->name('hrm.unlock')->middleware('role:super-admin,admin');

    Route::middleware(['hrm.unlock'])->group(function () use ($pickPermission, $resourceWithPerms) {
        Route::get('/hrm', [HrmDashboardController::class, 'index'])
            ->name('hrm.dashboard')->middleware('permission:' . $pickPermission('employees', 'view'));
        Route::get('/hrm/reports', [HrmDashboardController::class, 'report'])
            ->name('hrm.report')->middleware('permission:' . $pickPermission('attendance', 'view'));
        Route::get('/hrm/monthly-attendance', [EmployeeMonthlyAttendanceController::class, 'index'])
            ->name('hrm.monthly_attendance')->middleware('permission:' . $pickPermission('attendance', 'view'));
        Route::post('/hrm/monthly-attendance/sync', [EmployeeMonthlyAttendanceController::class, 'sync'])
            ->name('hrm.monthly_attendance.sync')->middleware('permission:' . $pickPermission('attendance', 'create'));
        Route::post('/hrm/monthly-attendance/{record}/approve', [EmployeeMonthlyAttendanceController::class, 'approveRow'])
            ->name('hrm.monthly_attendance.approve')->middleware('role:super-admin,admin');
        Route::post('/hrm/monthly-attendance/{record}/reopen', [EmployeeMonthlyAttendanceController::class, 'reopen'])
            ->name('hrm.monthly_attendance.reopen')->middleware('role:super-admin');
        Route::get('/hrm/payslips', [HrmPayslipController::class, 'index'])
            ->name('hrm.payslips')->middleware('permission:' . $pickPermission('employees', 'view'));
        Route::post('/hrm/payslips', [HrmPayslipController::class, 'store'])
            ->name('hrm.payslips.store')->middleware('permission:' . $pickPermission('employees', 'edit'));
        Route::get('/hrm/payslips/{employee}/{month}/print', [HrmPayslipController::class, 'print'])
            ->name('hrm.payslips.print')->middleware('permission:' . $pickPermission('employees', 'view'));
        Route::delete('/hrm/payslips/{payslip}', [HrmPayslipController::class, 'destroy'])
            ->name('hrm.payslips.destroy')->middleware('permission:' . $pickPermission('employees', 'delete'));

        // Admin & Super Admin: View Holidays (branch-wise filter)
        Route::middleware(['role:super-admin,admin'])->group(function () {
            Route::get('/hrm/holidays', [HolidayController::class, 'index'])->name('hrm.holidays.index');
        });

        // Super Admin Only: Holiday Management & Leave Management
        Route::middleware(['role:super-admin'])->group(function () {
            Route::post('/hrm/holidays', [HolidayController::class, 'store'])->name('hrm.holidays.store');
            Route::delete('/hrm/holidays/{holiday}', [HolidayController::class, 'destroy'])->name('hrm.holidays.destroy');

            Route::get('/hrm/leaves', [LeaveController::class, 'index'])->name('hrm.leaves.index');
            Route::post('/hrm/leaves', [LeaveController::class, 'store'])->name('hrm.leaves.store');
            Route::post('/hrm/leaves/{leave}/approve', [LeaveController::class, 'approve'])->name('hrm.leaves.approve');
            Route::post('/hrm/leaves/{leave}/reject', [LeaveController::class, 'reject'])->name('hrm.leaves.reject');
            Route::delete('/hrm/leaves/{leave}', [LeaveController::class, 'destroy'])->name('hrm.leaves.destroy');
        });

        $resourceWithPerms('employees', EmployeeController::class, 'employees');
        Route::get('/old-employees', [EmployeeController::class, 'oldEmployees'])
            ->name('employees.old')->middleware('role:super-admin');
        Route::post('/employees/{employee}/disable', [EmployeeController::class, 'disable'])
            ->name('employees.disable')->middleware('role:super-admin');
        Route::post('/employees/{employee}/enable', [EmployeeController::class, 'enable'])
            ->name('employees.enable')->middleware('role:super-admin');
        Route::post('/employees/{employee}/reset-password', [EmployeeController::class, 'resetPortalPassword'])
            ->name('employees.reset-password')->middleware('role:super-admin,admin');
        Route::get('/employees/{employee}/documents/{type}', [EmployeeController::class, 'downloadDocument'])
            ->name('employees.documents.download')->middleware('permission:' . $pickPermission('employees', 'view'));
    });

    $resourceWithPerms('tasks', TaskController::class, 'tasks');

    Route::middleware(['hrm.unlock'])->group(function () use ($pickPermission) {
        Route::get('/attendance', [AttendanceController::class, 'index'])
            ->name('attendance.index')->middleware('permission:' . $pickPermission('attendance', 'view'));
        Route::post('/attendance', [AttendanceController::class, 'store'])
            ->name('attendance.store')->middleware('permission:' . $pickPermission('attendance', 'create'));
        Route::post('/attendance/checkin-requests/{checkinRequest}/approve', [AttendanceController::class, 'approveCheckinRequest'])
            ->name('attendance.checkin_requests.approve')->middleware('role:super-admin,admin');
        Route::post('/attendance/checkin-requests/{checkinRequest}/reject', [AttendanceController::class, 'rejectCheckinRequest'])
            ->name('attendance.checkin_requests.reject')->middleware('role:super-admin,admin');
    });

    $resourceWithPerms('vendors', VendorController::class, 'vendors');
    $resourceWithPerms('purchases', PurchaseController::class, 'purchases');

    // Finance Section
    $resourceWithPerms('invoices', InvoiceController::class, 'invoices');
    $resourceWithPerms('payments', PaymentController::class, 'payments');
    $resourceWithPerms('expenses', ExpenseController::class, 'expenses');

    // Support & Schedule
    $resourceWithPerms('complaints', ComplaintController::class, 'complaints');
    $resourceWithPerms('documents', DocumentController::class, 'documents');
    Route::get('/calendar', [CalendarController::class, 'index'])
        ->name('calendar.index')->middleware('permission:' . $pickPermission('calendar', 'view'));

    // Reports & Analytics
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index')->middleware('permission:' . $pickPermission('reports', 'view'));

    // Administration
    $resourceWithPerms('branches', BranchController::class, 'branches', withShow: false);
    $resourceWithPerms('users', UserController::class, 'users');
    $resourceWithPerms('roles', RoleController::class, 'roles');

    Route::get('/settings', [SettingController::class, 'index'])
        ->name('settings.index')->middleware('permission:' . $pickPermission('settings', 'view'));
    Route::post('/settings', [SettingController::class, 'store'])
        ->name('settings.store')->middleware('permission:' . $pickPermission('settings', 'edit'));
    // Instant save for the Modules tab switches (no full form submit).
    Route::post('/settings/module', [SettingController::class, 'toggleModule'])
        ->name('settings.module')->middleware('permission:' . $pickPermission('settings', 'edit'));

    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index')->middleware('permission:' . $pickPermission('audit_logs', 'view'));

    // Global Search & Notifications — every role may search; the controllers
    // filter their own results down to what the caller is allowed to see.
    Route::get('/search', SearchController::class)->name('search');
    Route::get('/notifications', NotificationController::class)->name('notifications');
    Route::post('/notifications/mark-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark_read');
    }); // end role:super-admin,admin
});

Route::get('/run-migrations', function () {
\Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

Route::get('/run-migrations-fresh-seed', function () {
    \Illuminate\Support\Facades\Artisan::call('migrate:fresh', [
        '--seed' => true,
        '--force' => true,
    ]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

Route::get('/run-seed', function () {
    \Illuminate\Support\Facades\Artisan::call('db:seed', [
        '--force' => true,
    ]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

Route::get('/run-seed-permissions', function () {
    \Illuminate\Support\Facades\Artisan::call('db:seed', [
        '--class' => 'RoleAndPermissionSeeder',
        '--force' => true,
    ]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

require __DIR__ . '/auth.php';
