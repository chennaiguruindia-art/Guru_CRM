<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'paid_leave_total')) {
                $table->decimal('paid_leave_total', 5, 1)->default(18.0)->after('status');
            }
            if (! Schema::hasColumn('employees', 'paid_leave_balance')) {
                $table->decimal('paid_leave_balance', 5, 1)->default(18.0)->after('paid_leave_total');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $columns = array_filter(
                ['paid_leave_total', 'paid_leave_balance'],
                fn (string $col) => Schema::hasColumn('employees', $col)
            );
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
