<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Họ tên mặc định của admin chứa tên trường cũ: đổi thành tên trung tính để không bị lỗi thời.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'admin')
            ->where('full_name', 'like', 'Quản trị trường %')
            ->update(['full_name' => 'Quản trị viên']);
    }

    public function down(): void {}
};
