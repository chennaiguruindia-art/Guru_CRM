<?php

use App\Http\Controllers\Api\AmcController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\CalendarController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\EstimationController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\FcmController;
use App\Http\Controllers\Api\HolidayController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\MaintenanceController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PlantController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\QuotationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VendorController;
use App\Http\Controllers\Api\WorkOrderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SearchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Permission Helpers
|--------------------------------------------------------------------------
|
| Resolve dynamic module action permissions based on config/permissions.php
|
*/
$pickPermission = function (string $module, string ...$candidates): string {
    $available = config("permissions.modules.{$module}", []);

    foreach ($candidates as $candidate) {
        if (in_array($candidate, $available, true)) {
            return "{$module}.{$candidate}";
        }
    }

    return "{$module}.view";
};

/**
 * Register an API resource route with granular permission enforcement.
 * Names are prefixed with 'api.' to prevent collision with web resource routes.
 */
$apiResourceWithPerms = function (string $uri, string $controller, string $module) use ($pickPermission): void {
    $resourceName = 'api.' . str_replace('-', '_', $uri);

    Route::apiResource($uri, $controller)
        ->names($resourceName)
        ->only(['index', 'show'])
        ->middleware('permission:' . $pickPermission($module, 'view'));

    Route::apiResource($uri, $controller)
        ->names($resourceName)
        ->only(['store'])
        ->middleware('permission:' . $pickPermission($module, 'create'));

    Route::apiResource($uri, $controller)
        ->names($resourceName)
        ->only(['update'])
        ->middleware('permission:' . $pickPermission($module, 'edit', 'create'));

    Route::apiResource($uri, $controller)
        ->names($resourceName)
        ->only(['destroy'])
        ->middleware('permission:' . $pickPermission($module, 'delete', 'edit'));
};

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
|
| Designed specifically for Mobile App (iOS / Android / Flutter / React Native).
| Token-based authentication powered by Laravel Sanctum.
|
*/
Route::prefix('v1')->group(function () use ($pickPermission, $apiResourceWithPerms) {

    // Public authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->name('api.auth.login');
        Route::post('employee-login', [AuthController::class, 'employeeLogin'])->name('api.auth.employee_login');
    });

    // Authenticated API routes
    Route::middleware(['auth:sanctum'])->group(function () use ($pickPermission, $apiResourceWithPerms) {

        // User & Auth Management
        Route::prefix('auth')->group(function () {
            Route::get('me', [AuthController::class, 'me'])->name('api.auth.me');
            Route::post('logout', [AuthController::class, 'logout'])->name('api.auth.logout');
            Route::post('profile', [AuthController::class, 'updateProfile'])->name('api.auth.profile');
            Route::post('password', [AuthController::class, 'updatePassword'])->name('api.auth.password');
        });

        // ─── Employee HRM Self-Service Portal ───────────────────────────
        Route::prefix('portal')->group(function () {
            Route::get('dashboard', [\App\Http\Controllers\Api\PortalController::class, 'dashboard'])->name('api.portal.dashboard');
            Route::post('punch-in', [\App\Http\Controllers\Api\PortalController::class, 'punchIn'])->name('api.portal.punch_in');
            Route::post('punch-out', [\App\Http\Controllers\Api\PortalController::class, 'punchOut'])->name('api.portal.punch_out');
            Route::get('attendance', [\App\Http\Controllers\Api\PortalController::class, 'attendance'])->name('api.portal.attendance');
            Route::get('profile', [\App\Http\Controllers\Api\PortalController::class, 'profile'])->name('api.portal.profile');
            Route::post('profile', [\App\Http\Controllers\Api\PortalController::class, 'updateProfile'])->name('api.portal.update_profile');
            Route::get('profile/documents/{type}', [\App\Http\Controllers\Api\PortalController::class, 'downloadProfileDocument'])->name('api.portal.profile.documents.download');
            Route::get('payslips', [\App\Http\Controllers\Api\PortalController::class, 'payslips'])->name('api.portal.payslips');
            Route::get('payslips/download', [\App\Http\Controllers\Api\PortalController::class, 'downloadPayslip'])->name('api.portal.payslips.download');
            Route::get('holidays', [HolidayController::class, 'portalIndex'])->name('api.portal.holidays');
            Route::get('leaves', [LeaveController::class, 'portalIndex'])->name('api.portal.leaves.index');
            Route::post('leaves', [LeaveController::class, 'portalStore'])->name('api.portal.leaves.store');
        });

        // App Lookups (metadata, dropdown choices, status choices)
        Route::get('lookups', [LookupController::class, 'index'])->name('api.lookups');

        // ─── Firebase Cloud Messaging (Flutter Mobile Push) ─────────────
        Route::prefix('fcm')->group(function () {
            Route::post('token', [FcmController::class, 'registerToken'])->name('api.fcm.register');
            Route::delete('token', [FcmController::class, 'removeToken'])->name('api.fcm.remove');
            Route::post('remove-token', [FcmController::class, 'removeToken'])->name('api.fcm.remove_post');
            Route::get('devices', [FcmController::class, 'devices'])->name('api.fcm.devices');
            Route::post('test', [FcmController::class, 'sendTest'])->name('api.fcm.test');
        });

        // ─── CRM & Admin API Routes (Strictly Super Admin & Branch Admins ONLY) ───
        Route::middleware(['role:super-admin,admin'])->group(function () use ($pickPermission, $apiResourceWithPerms) {

        Route::post('hrm/unlock', [\App\Http\Controllers\HrmUnlockController::class, 'unlockApi'])
            ->name('api.hrm.unlock');

        // Dashboard & Analytics
        Route::get('dashboard', [DashboardController::class, 'index'])->name('api.dashboard');
        Route::get('dashboard/stats', [DashboardController::class, 'stats'])->name('api.dashboard.stats');

        // Global Search & Notifications
        Route::get('search', SearchController::class)->name('api.search');
        Route::get('notifications', NotificationController::class)->name('api.notifications');
        Route::post('notifications/mark-read', [NotificationController::class, 'markAsRead'])->name('api.notifications.mark_read');
        Route::post('fcm/send', [FcmController::class, 'send'])->name('api.fcm.send');

        // ─── CRM & Clients ──────────────────────────────────────────────
        $apiResourceWithPerms('leads', LeadController::class, 'leads');
        Route::post('leads/{lead}/convert', [LeadController::class, 'convert'])
            ->name('api.leads.convert')->middleware('permission:leads.convert');
        Route::post('leads/{lead}/reject', [LeadController::class, 'reject'])
            ->name('api.leads.reject')->middleware('permission:' . $pickPermission('leads', 'edit', 'delete'));
        Route::post('leads/{lead}/activity', [LeadController::class, 'addActivity'])
            ->name('api.leads.activity')->middleware('permission:' . $pickPermission('leads', 'edit', 'create'));

        // Also allow POST for updating leads with file upload (visiting card)
        Route::post('leads/{lead}', [LeadController::class, 'update'])
            ->name('api.leads.update.post')->middleware('permission:' . $pickPermission('leads', 'edit', 'create'));

        // Lead Channels
        Route::get('cold-calls', [LeadController::class, 'coldCalls'])
            ->name('api.cold_calls.index')->middleware('permission:leads.view');
        Route::get('promotion-emails', [LeadController::class, 'promotionEmails'])
            ->name('api.promotion_emails.index')->middleware('permission:leads.promotion');
        Route::get('client-visits', [LeadController::class, 'clientVisits'])
            ->name('api.client_visits.index')->middleware('permission:leads.existing_client');
        Route::get('existing-client-visits', [LeadController::class, 'clientVisits'])
            ->name('api.existing_client_visits.index')->middleware('permission:leads.existing_client');

        $apiResourceWithPerms('customers', CustomerController::class, 'customers');

        // ─── Sales & Projects ───────────────────────────────────────────
        $apiResourceWithPerms('estimations', EstimationController::class, 'estimations');

        $apiResourceWithPerms('quotations', QuotationController::class, 'quotations');
        Route::patch('quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])
            ->name('api.quotations.status')->middleware('permission:' . $pickPermission('quotations', 'edit', 'create'));

        $apiResourceWithPerms('projects', ProjectController::class, 'projects');
        $apiResourceWithPerms('work-orders', WorkOrderController::class, 'work_orders');

        // ─── Horticulture (Nursery & Garden) ────────────────────────────
        $apiResourceWithPerms('plants', PlantController::class, 'plants');
        Route::post('plants/{plant}', [PlantController::class, 'update'])
            ->name('api.plants.update.post')->middleware('permission:' . $pickPermission('plants', 'edit', 'create'));

        $apiResourceWithPerms('inventory', InventoryController::class, 'inventory');
        Route::post('inventory/{inventory}/adjust', [InventoryController::class, 'adjustStock'])
            ->name('api.inventory.adjust')->middleware('permission:' . $pickPermission('inventory', 'adjust', 'edit'));

        $apiResourceWithPerms('maintenance', MaintenanceController::class, 'maintenance');
        $apiResourceWithPerms('amc', AmcController::class, 'amc');

        // ─── Operations & Field Staff ────────────────────────────────────
        $apiResourceWithPerms('tasks', TaskController::class, 'tasks');
        Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])
            ->name('api.tasks.status')->middleware('permission:' . $pickPermission('tasks', 'edit', 'create'));

        Route::middleware(['hrm.unlock'])->group(function () use ($pickPermission, $apiResourceWithPerms) {
            Route::get('attendance', [AttendanceController::class, 'index'])
                ->name('api.attendance.index')->middleware('permission:' . $pickPermission('attendance', 'view'));
            Route::post('attendance', [AttendanceController::class, 'store'])
                ->name('api.attendance.store')->middleware('permission:' . $pickPermission('attendance', 'create'));
            Route::post('attendance/punch', [AttendanceController::class, 'punch'])
                ->name('api.attendance.punch')->middleware('permission:' . $pickPermission('attendance', 'create'));
            Route::get('attendance/my-attendance', [AttendanceController::class, 'myAttendance'])
                ->name('api.attendance.my_attendance')->middleware('permission:' . $pickPermission('attendance', 'view'));
            Route::get('attendance/checkin-requests', [AttendanceController::class, 'checkinRequests'])
                ->name('api.attendance.checkin_requests.index');
            Route::post('attendance/checkin-requests/{checkinRequest}/approve', [AttendanceController::class, 'approveCheckinRequest'])
                ->name('api.attendance.checkin_requests.approve');
            Route::post('attendance/checkin-requests/{checkinRequest}/reject', [AttendanceController::class, 'rejectCheckinRequest'])
                ->name('api.attendance.checkin_requests.reject');

            $apiResourceWithPerms('employees', EmployeeController::class, 'employees');
            Route::post('employees/{employee}/reset-password', [EmployeeController::class, 'resetPortalPassword'])
                ->name('api.employees.reset_password');

            // Monthly Attendance & Two-Step Paid Leave / LOP Approval
            Route::get('hrm/monthly-attendance', [\App\Http\Controllers\Api\EmployeeMonthlyAttendanceController::class, 'index'])
                ->name('api.hrm.monthly_attendance')->middleware('permission:' . $pickPermission('attendance', 'view'));
            Route::post('hrm/monthly-attendance/sync', [\App\Http\Controllers\Api\EmployeeMonthlyAttendanceController::class, 'sync'])
                ->name('api.hrm.monthly_attendance.sync')->middleware('permission:' . $pickPermission('attendance', 'create'));
            Route::post('hrm/monthly-attendance/{record}/approve', [\App\Http\Controllers\Api\EmployeeMonthlyAttendanceController::class, 'approve'])
                ->name('api.hrm.monthly_attendance.approve');
            Route::post('hrm/monthly-attendance/{record}/reopen', [\App\Http\Controllers\Api\EmployeeMonthlyAttendanceController::class, 'reopen'])
                ->name('api.hrm.monthly_attendance.reopen')->middleware('role:super-admin');
        });
        $apiResourceWithPerms('vendors', VendorController::class, 'vendors');
        $apiResourceWithPerms('purchases', PurchaseController::class, 'purchases');

        // ─── Finance & Billing ──────────────────────────────────────────
        $apiResourceWithPerms('invoices', InvoiceController::class, 'invoices');
        $apiResourceWithPerms('payments', PaymentController::class, 'payments');
        $apiResourceWithPerms('expenses', ExpenseController::class, 'expenses');
        Route::post('expenses/{expense}', [ExpenseController::class, 'update'])
            ->name('api.expenses.update.post')->middleware('permission:' . $pickPermission('expenses', 'edit', 'create'));

        // ─── Support & Schedule ─────────────────────────────────────────
        $apiResourceWithPerms('complaints', ComplaintController::class, 'complaints');
        Route::patch('complaints/{complaint}/resolve', [ComplaintController::class, 'resolve'])
            ->name('api.complaints.resolve')->middleware('permission:' . $pickPermission('complaints', 'resolve', 'edit'));

        $apiResourceWithPerms('documents', DocumentController::class, 'documents');
        Route::get('calendar', [CalendarController::class, 'index'])
            ->name('api.calendar.index')->middleware('permission:' . $pickPermission('calendar', 'view'));

        // ─── Reports & Analytics ────────────────────────────────────────
        Route::get('reports', [ReportController::class, 'index'])
            ->name('api.reports.index')->middleware('permission:' . $pickPermission('reports', 'view'));

        // ─── Administration (Super Admin / Admin) ───────────────────────
        $apiResourceWithPerms('branches', BranchController::class, 'branches');
        $apiResourceWithPerms('users', UserController::class, 'users');
        $apiResourceWithPerms('roles', RoleController::class, 'roles');

        Route::get('settings', [SettingController::class, 'index'])
            ->name('api.settings.index')->middleware('permission:' . $pickPermission('settings', 'view'));
        Route::post('settings', [SettingController::class, 'store'])
            ->name('api.settings.store')->middleware('permission:' . $pickPermission('settings', 'edit'));

        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('api.audit_logs.index')->middleware('permission:' . $pickPermission('audit_logs', 'view'));
        }); // end role:super-admin,admin

        // ─── Super Admin Only: Holiday & Leave Management ───────────────
        Route::middleware(['role:super-admin'])->prefix('hrm')->group(function () {
            Route::get('holidays', [HolidayController::class, 'index'])->name('api.hrm.holidays.index');
            Route::post('holidays', [HolidayController::class, 'store'])->name('api.hrm.holidays.store');
            Route::delete('holidays/{holiday}', [HolidayController::class, 'destroy'])->name('api.hrm.holidays.destroy');

            Route::get('leaves', [LeaveController::class, 'index'])->name('api.hrm.leaves.index');
            Route::post('leaves', [LeaveController::class, 'store'])->name('api.hrm.leaves.store');
            Route::post('leaves/{leave}/approve', [LeaveController::class, 'approve'])->name('api.hrm.leaves.approve');
            Route::post('leaves/{leave}/reject', [LeaveController::class, 'reject'])->name('api.hrm.leaves.reject');
            Route::delete('leaves/{leave}', [LeaveController::class, 'destroy'])->name('api.hrm.leaves.destroy');
        });
    });
});
