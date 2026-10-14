<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 20); // ví dụ 2025-2026
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'name']);
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('number'); // 1 hoặc 2
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamp('grades_locked_at')->nullable(); // có giá trị = đã khóa điểm, admin mở khóa
            $table->timestamps();

            $table->unique(['academic_year_id', 'number']);
        });

        // Model của bảng này đặt tên SchoolClass
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->string('name', 20); // 10A1
            $table->unsignedTinyInteger('grade_level'); // 10, 11, 12
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'name']);
            $table->index(['school_id', 'grade_level']);
        });

        // Lịch sử xếp lớp. Lưu ý: academic_year_id phải khớp năm học của lớp,
        // việc này kiểm tra bằng code và test, không ràng buộc ở CSDL.
        Schema::create('class_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->date('joined_at')->nullable();
            $table->date('left_at')->nullable();
            $table->timestamps();

            // Mỗi học sinh chỉ thuộc 1 lớp trong 1 năm học
            $table->unique(['student_id', 'academic_year_id']);
            $table->index('class_id');
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name', 100);
            $table->string('type', 20)->default('score'); // score = tính điểm | comment = nhận xét Đạt/Chưa đạt
            $table->boolean('is_elective')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'code']);
        });

        // Môn học ở khối nào, bao nhiêu tiết cả năm (dùng để tính số cột điểm TX)
        Schema::create('subject_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('grade_level');
            $table->unsignedSmallInteger('periods_per_year');
            $table->timestamps();

            $table->unique(['subject_id', 'grade_level']);
        });

        // Môn lựa chọn theo từng học sinh
        Schema::create('student_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'academic_year_id'], 'student_subjects_unique');
        });

        // Giáo viên nào dạy môn nào ở lớp nào (quyền nhập điểm dựa vào bảng này, kiểm tra ở Policy)
        Schema::create('teaching_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['class_id', 'subject_id'], 'teaching_assignments_class_subject_unique');
            $table->index('teacher_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_assignments');
        Schema::dropIfExists('student_subjects');
        Schema::dropIfExists('subject_levels');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('class_students');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('academic_years');
    }
};
