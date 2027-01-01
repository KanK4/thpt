<?php

namespace App\Services\Announcements;

use App\Enums\AnnouncementType;
use App\Enums\Role;
use Illuminate\Support\Str;

/** Chia thông báo thành nhóm để lọc. Suy ra từ loại và tiêu đề, không cần thêm cột. */
final class NotificationGroup
{
    public static function of(AnnouncementItem $item): string
    {
        return match (true) {
            Str::startsWith($item->title, 'Tin nhắn học sinh') => 'hs',
            Str::startsWith($item->title, 'Tin nhắn phụ huynh') => 'ph',
            Str::startsWith($item->title, 'Giáo viên trả lời') => 'gv',
            Str::startsWith($item->title, ['Đơn xin nghỉ', 'Con vắng']) => 'nghi',
            $item->type === AnnouncementType::Timetable => 'lich',
            $item->type === AnnouncementType::GradesPublished,
            $item->type === AnnouncementType::Homework,
            Str::startsWith($item->title, ['Điểm mới', 'Đã công bố', 'Đã thu hồi', 'Đã cập nhật nhận xét']) => 'hoc',
            default => 'truong',
        };
    }

    /** @return array<string, string> các nhóm hiện cho từng vai trò */
    public static function labelsFor(Role $role): array
    {
        return match ($role) {
            Role::Teacher => ['truong' => 'Trường & lớp', 'hs' => 'Học sinh', 'ph' => 'Phụ huynh', 'nghi' => 'Xin nghỉ', 'lich' => 'Lịch dạy', 'hoc' => 'Học tập'],
            Role::Student, Role::Guardian => ['truong' => 'Trường & lớp', 'gv' => 'Giáo viên trả lời', 'hoc' => 'Học tập', 'lich' => 'Thời khóa biểu', 'nghi' => 'Nghỉ học'],
            Role::Admin => ['truong' => 'Trường & lớp', 'hs' => 'Học sinh', 'ph' => 'Phụ huynh', 'gv' => 'Giáo viên', 'nghi' => 'Xin nghỉ', 'hoc' => 'Học tập', 'lich' => 'Lịch'],
        };
    }
}
