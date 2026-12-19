<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects');
            $table->foreignId('semester_id')->constrained('semesters');
            $table->text('content');
            $table->foreignId('written_by')->constrained('users');
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'semester_id'], 'subject_comments_unique_slot');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_comments');
    }
};
