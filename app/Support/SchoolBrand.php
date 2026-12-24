<?php

namespace App\Support;

use App\Models\School;

/** Trường dùng để hiện tên và ảnh: trường của người đang đăng nhập, khách thì lấy trường đang hoạt động đầu tiên. */
final class SchoolBrand
{
    public static function school(): ?School
    {
        return auth()->user()?->school ?? School::where('is_active', true)->orderBy('id')->first();
    }

    public static function name(?School $school): string
    {
        return $school ? preg_replace('/^Trường\s+/u', '', $school->name) : 'THPT ABC';
    }

    public static function logoUrl(?School $school): ?string
    {
        return $school?->logo_path
            ? route('school.logo', ['v' => substr(basename($school->logo_path), 0, 8)])
            : null;
    }
}
