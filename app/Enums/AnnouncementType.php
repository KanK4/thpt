<?php

namespace App\Enums;

enum AnnouncementType: string
{
    case GradesPublished = 'grades_published';
    case Homework = 'homework';
    case Timetable = 'timetable';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::GradesPublished => 'Điểm mới',
            self::Homework => 'Bài tập',
            self::Timetable => 'Thời khóa biểu',
            self::General => 'Thông báo chung',
        };
    }
}
