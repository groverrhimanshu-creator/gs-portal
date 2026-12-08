<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ledger: every change to a student's class balance is recorded here.
        Schema::create('balance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->integer('change');                 // +10 when paid, -1 when a class is completed
            $table->integer('balance_after');
            $table->string('reason', 30);              // manual_payment, stripe, class_completed, opening, adjustment
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('method', 40)->nullable();  // Cash, Bank transfer, Interac e-Transfer, UPI...
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_entries');
    }
};
