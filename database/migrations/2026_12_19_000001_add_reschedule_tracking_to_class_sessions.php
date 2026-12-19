<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->unsignedSmallInteger('reschedule_count')->default(0);
            $table->dateTime('rescheduled_at')->nullable();
            $table->dateTime('original_starts_at')->nullable(); // first time the class was booked for (UTC)
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn(['reschedule_count', 'rescheduled_at', 'original_starts_at']);
        });
    }
};
