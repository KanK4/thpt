<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Nạp DỮ LIỆU MẪU. Chỉ chạy sau migrate:fresh (nạp lần 2 trên CSDL đã có dữ liệu sẽ bị trùng khóa).
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->error('Không chạy seeder dữ liệu mẫu trên môi trường production.');

            return;
        }

        $this->call([
            AcademicSeeder::class,
            PeopleSeeder::class,
            ScoreSeeder::class,
            GoalSeeder::class,
            TimetableSeeder::class,
            HomeworkSeeder::class,
            AnnouncementSeeder::class,
            AiSeeder::class,
            DemoSeeder::class,
        ]);
    }
}