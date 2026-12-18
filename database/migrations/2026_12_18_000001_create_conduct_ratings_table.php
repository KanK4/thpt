<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conduct_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools');
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters');
            $table->string('level', 10);
            $table->string('note', 255)->nullable();
            $table->foreignId('rated_by')->constrained('users');
            // Cờ chốt: có giá trị thì học sinh, phụ huynh mới thấy; muốn sửa phải bỏ chốt.
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'semester_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conduct_ratings');
    }
};
