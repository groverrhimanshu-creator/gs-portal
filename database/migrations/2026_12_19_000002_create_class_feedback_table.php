<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_session_id')->constrained('class_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 10);                       // student or teacher (who wrote it)
            $table->unsignedTinyInteger('rating');            // 1 to 5
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['class_session_id', 'user_id']);  // one feedback per person per class
            $table->index(['role', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_feedback');
    }
};
