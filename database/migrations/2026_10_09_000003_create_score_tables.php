<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chỉ lưu điểm gốc. ĐTB tính khi cần, không lưu.
        Schema::create('scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('type', 5);                       // TX | GK | CK
            $table->unsignedTinyInteger('seq')->default(1);  // thứ tự lần TX; GK và CK luôn là 1
            $table->decimal('value', 4, 2);                  // tuyệt đối không dùng float
            $table->date('score_date');
            $table->string('status', 12)->default('draft');  // draft | published
            $table->timestamp('published_at')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'semester_id', 'type', 'seq'], 'scores_unique_slot');
            $table->index(['student_id', 'semester_id', 'status']);
            $table->index(['subject_id', 'semester_id']);
        });

        // Ràng buộc 0 đến 10 (cần MariaDB 10.2.1 trở lên, XAMPP hiện tại là 10.4.32)
        DB::statement('ALTER TABLE scores ADD CONSTRAINT scores_value_range CHECK (`value` >= 0 AND `value` <= 10)');

        // Môn nhận xét: Đạt / Chưa đạt
        Schema::create('comment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('result', 12);                    // pass | fail
            $table->string('status', 12)->default('draft');  // draft | published
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'subject_id', 'semester_id'], 'comment_results_unique_slot');
        });

        // Lịch sử sửa điểm. Giữ lại cả khi điểm bị xóa (score_id về NULL).
        Schema::create('score_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('score_id')->nullable()->constrained('scores')->nullOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('action', 20); // created | updated | published | unpublished | deleted
            $table->decimal('old_value', 4, 2)->nullable();
            $table->decimal('new_value', 4, 2)->nullable();
            $table->string('old_status', 12)->nullable();
            $table->string('new_status', 12)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['student_id', 'semester_id']);
        });

        // Tùy chọn: xếp loại học tập / rèn luyện của học kỳ
        Schema::create('term_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('academic_rating', 20)->nullable();
            $table->string('conduct_rating', 20)->nullable();
            $table->string('status', 12)->default('draft'); // draft | published
            $table->timestamps();

            $table->unique(['student_id', 'semester_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('term_results');
        Schema::dropIfExists('score_audit_logs');
        Schema::dropIfExists('comment_results');
        Schema::dropIfExists('scores');
    }
};
