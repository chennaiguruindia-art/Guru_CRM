<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->change();

            if (!Schema::hasColumn('quotations', 'client_name')) {
                $table->string('client_name')->nullable()->after('customer_id');
            }
            if (!Schema::hasColumn('quotations', 'client_address')) {
                $table->text('client_address')->nullable()->after('client_name');
            }
            if (!Schema::hasColumn('quotations', 'contact')) {
                $table->string('contact')->nullable()->after('client_address');
            }
            if (!Schema::hasColumn('quotations', 'type_of_service')) {
                $table->string('type_of_service')->nullable()->after('contact');
            }
            if (!Schema::hasColumn('quotations', 'area')) {
                $table->string('area')->nullable()->after('type_of_service');
            }
            if (!Schema::hasColumn('quotations', 'frequency')) {
                $table->string('frequency')->nullable()->after('area');
            }
            if (!Schema::hasColumn('quotations', 'approximate_value')) {
                $table->decimal('approximate_value', 12, 2)->nullable()->after('frequency');
            }
            if (!Schema::hasColumn('quotations', 'approved_value')) {
                $table->string('approved_value')->nullable()->after('approximate_value');
            }
            if (!Schema::hasColumn('quotations', 'remarks')) {
                $table->text('remarks')->nullable()->after('approved_value');
            }
            if (!Schema::hasColumn('quotations', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('remarks');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quotations', function (Blueprint $table) {
            foreach ([
                'client_name', 'client_address', 'contact', 'type_of_service',
                'area', 'frequency', 'approximate_value', 'approved_value', 'remarks',
            ] as $col) {
                if (Schema::hasColumn('quotations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
