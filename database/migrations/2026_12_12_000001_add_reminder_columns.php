<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dateTime('reminder_24h_sent_at')->nullable();
            $table->dateTime('reminder_1h_sent_at')->nullable();
            $table->dateTime('no_show_alerted_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dateTime('payment_reminder_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn(['reminder_24h_sent_at', 'reminder_1h_sent_at', 'no_show_alerted_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('payment_reminder_at');
        });
    }
};
