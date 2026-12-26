<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Một tài khoản phụ huynh được gắn nhiều học sinh. Không đổi dữ liệu. */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index('parent_user_id', 'students_parent_user_id_index');
            $table->dropUnique(['parent_user_id']);
        });
    }

    public function down(): void
    {
        // Chỉ quay lui được khi chưa có phụ huynh nào gắn hai con.
        Schema::table('students', function (Blueprint $table) {
            $table->unique('parent_user_id');
            $table->dropIndex('students_parent_user_id_index');
        });
    }
};
