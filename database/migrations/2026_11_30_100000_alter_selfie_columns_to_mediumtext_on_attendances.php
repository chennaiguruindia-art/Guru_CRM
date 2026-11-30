<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->mediumText('check_in_image')->nullable()->change();
            $table->mediumText('check_out_image')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('check_in_image')->nullable()->change();
            $table->string('check_out_image')->nullable()->change();
        });
    }
};
