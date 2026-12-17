<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A student says "I sent an e-Transfer" with a reference number and/or a receipt.
        // Classes are added only when the head coordinator approves it.
        Schema::create('etransfer_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('classes');
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3);
            $table->string('reference', 60)->nullable()->index();
            $table->string('receipt_path')->nullable();
            $table->string('receipt_name')->nullable();
            $table->string('student_note')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, approved, rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etransfer_payments');
    }
};
