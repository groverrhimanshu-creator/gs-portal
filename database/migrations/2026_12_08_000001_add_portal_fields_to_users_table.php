<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('student')->index()->after('password');
            $table->string('phone', 30)->nullable();
            $table->string('country', 2)->nullable();
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->string('grade', 20)->nullable();
            $table->string('subjects')->nullable();
            $table->string('currency', 3)->default('USD');
            $table->decimal('price_per_class', 10, 2)->nullable();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('classes_balance')->default(0);
            $table->decimal('credit', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teacher_id');
            $table->dropIndex(['role']);
            $table->dropColumn([
                'role', 'phone', 'country', 'timezone', 'grade', 'subjects',
                'currency', 'price_per_class', 'classes_balance', 'credit', 'is_active',
            ]);
        });
    }
};
