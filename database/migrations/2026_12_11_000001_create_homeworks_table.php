<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homeworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('assigned')->index();   // assigned (by teacher) | school (uploaded by student)
            $table->string('title');
            $table->text('instructions')->nullable();                    // teacher's instructions, or student's note for school work
            $table->date('due_date')->nullable();
            $table->string('attachment_path')->nullable();               // teacher's file, or the student's school file
            $table->string('attachment_name')->nullable();
            $table->string('submission_path')->nullable();               // student's answer file
            $table->string('submission_name')->nullable();
            $table->text('submission_note')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->string('status', 20)->default('assigned')->index();  // assigned | submitted | reviewed
            $table->text('feedback')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->string('recording_url', 500)->nullable()->after('meet_link');
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn('recording_url');
        });
        Schema::dropIfExists('homeworks');
    }
};
