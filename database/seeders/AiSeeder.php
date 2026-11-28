<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * DỮ LIỆU MẪU: bật Trợ lý AI cho trường mẫu (dòng settings riêng của trường). Chạy lại được (updateOrCreate).
 * Chạy sau AcademicSeeder. Muốn tắt thì dùng trang admin hoặc đặt setting_value = 0.
 */
class AiSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Không chạy seeder dữ liệu mẫu trên môi trường production.');

            return;
        }

        $school = School::firstOrFail();

        Setting::updateOrCreate(
            ['school_id' => $school->id, 'setting_key' => config('ai.enabled_key')],
            ['setting_value' => '1'],
        );
    }
}