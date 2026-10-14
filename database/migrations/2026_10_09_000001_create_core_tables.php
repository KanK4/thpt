<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 30)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tài khoản đăng nhập bằng username: HS<mã học sinh>, PH<mã học sinh>...
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('role', 20); // admin | teacher | student | parent
            $table->string('full_name', 150);
            $table->boolean('must_change_password')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable(); // khóa tạm khi đăng nhập sai nhiều lần
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['school_id', 'role']);
        });

        // Bảng phiên đăng nhập (SESSION_DRIVER=database)
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // Thu thập dữ liệu tối thiểu: không CCCD, không địa chỉ chi tiết, không dân tộc.
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            // Mỗi học sinh chỉ có 1 tài khoản phụ huynh
            $table->foreignId('parent_user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('student_code', 30);
            $table->string('full_name', 150);
            $table->date('date_of_birth');
            $table->string('gender', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('avatar_path')->nullable();
            $table->string('status', 20)->default('active'); // active | transferred | graduated | dropped
            $table->timestamps();

            $table->unique(['school_id', 'student_code']);
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('teacher_code', 30);
            $table->string('full_name', 150);
            $table->string('phone', 20)->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'teacher_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('students');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('schools');
    }
};
