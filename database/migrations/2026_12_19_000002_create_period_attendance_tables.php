<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mỗi tiết của một lớp trong một ngày MỘT lần điểm danh. Dòng ở đây nghĩa là "tiết này đã điểm danh",
        // kể cả khi cả lớp có mặt (khi đó period_attendances không có dòng nào).
        Schema::create('period_attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->date('attendance_date');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_id', 'attendance_date', 'period_id'], 'pa_sessions_slot_unique');
        });

        // Chỉ lưu học sinh vắng có phép, vắng không phép hoặc đi muộn ở tiết đó; không có dòng = có mặt.
        Schema::create('period_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('period_id')->constrained('periods')->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 20); // excused | unexcused | late
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'attendance_date', 'period_id'], 'pa_student_slot_unique');
            $table->index(['class_id', 'attendance_date'], 'pa_class_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_attendances');
        Schema::dropIfExists('period_attendance_sessions');
    }
};
