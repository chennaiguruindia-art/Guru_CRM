<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'portal_password_encrypted')) {
                $table->text('portal_password_encrypted')->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('employees', 'portal_password_set_at')) {
                $table->timestamp('portal_password_set_at')->nullable()->after('portal_password_encrypted');
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $columns = array_filter(
                ['portal_password_encrypted', 'portal_password_set_at'],
                fn (string $col) => Schema::hasColumn('employees', $col)
            );
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
