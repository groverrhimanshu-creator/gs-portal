<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 60)->nullable()->unique()->after('name');
            $table->boolean('is_head')->default(false);                 // head coordinator (Ritika)
            $table->boolean('must_change_password')->default(false);    // temporary password must be replaced at first login
            $table->string('student_code', 30)->nullable()->index();    // the client's own Student ID
        });

        // Students and teachers may have no email address; they sign in with a username instead.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['student_code']);
            $table->dropColumn(['username', 'is_head', 'must_change_password', 'student_code']);
        });
    }
};
