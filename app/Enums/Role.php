<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case Guardian = 'parent'; // "parent" là từ khóa dễ gây nhầm trong PHP nên đặt tên case là Guardian

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Quản trị trường',
            self::Teacher => 'Giáo viên',
            self::Student => 'Học sinh',
            self::Guardian => 'Phụ huynh',
        };
    }
}
