<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_monthly_attendances', function (Blueprint $table) {
            if (! Schema::hasColumn('employee_monthly_attendances', 'paid_leave_balance_snapshot')) {
                $table->decimal('paid_leave_balance_snapshot', 5, 1)->nullable()->after('no_of_permission');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'approved_paid_leave_days')) {
                $table->decimal('approved_paid_leave_days', 5, 1)->default(0)->after('paid_leave_balance_snapshot');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'lop_days')) {
                $table->decimal('lop_days', 5, 1)->default(0)->after('approved_paid_leave_days');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'paid_days')) {
                $table->decimal('paid_days', 5, 1)->default(0)->after('lop_days');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'approval_status')) {
                $table->string('approval_status', 20)->default('pending')->after('paid_days');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'branch_approved_by')) {
                $table->foreignId('branch_approved_by')->nullable()->after('approval_status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'branch_approved_at')) {
                $table->timestamp('branch_approved_at')->nullable()->after('branch_approved_by');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'super_admin_approved_by')) {
                $table->foreignId('super_admin_approved_by')->nullable()->after('branch_approved_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'super_admin_approved_at')) {
                $table->timestamp('super_admin_approved_at')->nullable()->after('super_admin_approved_by');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'approval_remarks')) {
                $table->string('approval_remarks', 500)->nullable()->after('super_admin_approved_at');
            }
            if (! Schema::hasColumn('employee_monthly_attendances', 'balance_deducted')) {
                $table->boolean('balance_deducted')->default(false)->after('approval_remarks');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employee_monthly_attendances', function (Blueprint $table) {
            if (Schema::hasColumn('employee_monthly_attendances', 'branch_approved_by')) {
                $table->dropConstrainedForeignId('branch_approved_by');
            }
            if (Schema::hasColumn('employee_monthly_attendances', 'super_admin_approved_by')) {
                $table->dropConstrainedForeignId('super_admin_approved_by');
            }
            $columns = array_filter([
                'paid_leave_balance_snapshot',
                'approved_paid_leave_days',
                'lop_days',
                'paid_days',
                'approval_status',
                'branch_approved_at',
                'super_admin_approved_at',
                'approval_remarks',
                'balance_deducted',
            ], fn (string $col) => Schema::hasColumn('employee_monthly_attendances', $col));

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
