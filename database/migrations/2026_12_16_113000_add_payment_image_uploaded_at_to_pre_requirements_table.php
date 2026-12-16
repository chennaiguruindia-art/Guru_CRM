<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pre_requirements', function (Blueprint $table) {
            $table->timestamp('payment_image_uploaded_at')->nullable()->after('payment_image');
        });
    }

    public function down(): void
    {
        Schema::table('pre_requirements', function (Blueprint $table) {
            $table->dropColumn('payment_image_uploaded_at');
        });
    }
};
