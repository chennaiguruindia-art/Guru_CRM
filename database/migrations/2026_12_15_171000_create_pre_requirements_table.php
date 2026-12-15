<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pre_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->date('requirement_date');
            $table->string('title');
            $table->text('details')->nullable();
            $table->decimal('cost', 12, 2);
            $table->string('status', 20)->default('Pending');
            $table->decimal('paid_amount', 12, 2)->nullable();
            $table->string('payment_image')->nullable();
            $table->text('payment_remarks')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'requirement_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pre_requirements');
    }
};
