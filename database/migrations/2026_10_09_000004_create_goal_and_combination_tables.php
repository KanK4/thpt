<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mục tiêu do học sinh tự đặt.
        // semester_id = NULL nghĩa là mục tiêu cả năm; subject_id = NULL nghĩa là mục tiêu ĐTB chung.
        // Lưu ý: MySQL coi các giá trị NULL là khác nhau nên ràng buộc unique dưới đây
        // không chặn trùng khi có cột NULL, phần đó kiểm tra bằng code.
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('target_value', 4, 2);
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id', 'semester_id', 'subject_id'], 'goals_unique_target');
        });

        // Danh mục tổ hợp dùng chung toàn hệ thống (A00, A01, B00, C00, D01...), nên không có school_id
        Schema::create('combinations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::create('combination_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();

            $table->unique(['combination_id', 'subject_id']);
        });

        // Tổ hợp học sinh quan tâm và nguồn điểm học sinh chọn để tính "Điểm tổ hợp tham khảo"
        Schema::create('student_combinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('combination_id')->constrained()->cascadeOnDelete();
            $table->string('score_source', 20)->default('year'); // semester_1 | semester_2 | year
            $table->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'combination_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_combinations');
        Schema::dropIfExists('combination_subjects');
        Schema::dropIfExists('combinations');
        Schema::dropIfExists('goals');
    }
};
