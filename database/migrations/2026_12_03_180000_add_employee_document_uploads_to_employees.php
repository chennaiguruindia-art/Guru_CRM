<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DOCUMENT_COLUMNS = [
        'aadhaar_document_path',
        'bank_account_document_path',
        'experience_letter_path',
        'degree_certificate_path',
        'marksheet_path',
        'relieving_letter_path',
        'previous_payslip_1_path',
        'previous_payslip_2_path',
        'previous_payslip_3_path',
    ];

    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'has_previous_experience')) {
                $table->boolean('has_previous_experience')->default(false);
            }

            foreach (self::DOCUMENT_COLUMNS as $column) {
                if (! Schema::hasColumn('employees', $column)) {
                    $table->string($column)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            [...self::DOCUMENT_COLUMNS, 'has_previous_experience'],
            fn (string $column): bool => Schema::hasColumn('employees', $column)
        ));

        if ($columns !== []) {
            Schema::table('employees', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
