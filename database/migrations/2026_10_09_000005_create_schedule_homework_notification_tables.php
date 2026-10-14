<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('number'); // tiết 1, 2, 3...
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->unique(['school_id', 'number']);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('name', 50);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'name']);
        });

        // Lịch gốc lặp hàng tuần. Ba ràng buộc unique chặn trùng lịch lớp / giáo viên / phòng.
        // Phòng có thể NULL (chưa xếp phòng) nên ràng buộc phòng chỉ có tác dụng khi đã chọn phòng.
        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('period_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 = thứ Hai ... 7 = Chủ nhật
            $table->timestamps();

            $table->unique(['semester_id', 'day_of_week', 'period_id', 'class_id'], 'tt_class_slot_unique');
            $table->unique(['semester_id', 'day_of_week', 'period_id', 'teacher_id'], 'tt_teacher_slot_unique');
            $table->unique(['semester_id', 'day_of_week', 'period_id', 'room_id'], 'tt_room_slot_unique');
        });

        // Thay đổi theo ngày cụ thể (nghỉ, dạy thay, đổi phòng)
        Schema::create('timetable_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('timetable_entry_id')->constrained()->cascadeOnDelete();
            $table->date('change_date');
            $table->string('type', 20); // cancelled | substitute | room_changed
            $table->foreignId('new_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->foreignId('new_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['timetable_entry_id', 'change_date']);
            $table->index('change_date');
        });

        // Bài tập giao cho cả lớp. "Quá hạn" được tính ra từ due_at, không lưu.
        Schema::create('homeworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->dateTime('due_at');
            $table->timestamps();

            $table->index(['class_id', 'due_at']);
        });

        // Trạng thái riêng từng học sinh; completed_at có giá trị = đã hoàn thành
        Schema::create('homework_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homework_id')->constrained('homeworks')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['homework_id', 'student_id']);
        });

        // Đặt tên announcements để không đụng bảng notifications có sẵn của Laravel
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30); // grades_published | homework | timetable | general
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'created_at']);
        });

        Schema::create('announcement_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['announcement_id', 'user_id']);
            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_recipients');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('homework_statuses');
        Schema::dropIfExists('homeworks');
        Schema::dropIfExists('timetable_changes');
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('periods');
    }
};
