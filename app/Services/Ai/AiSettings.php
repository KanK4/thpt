<?php

namespace App\Services\Ai;

use App\Models\Setting;

/**
 * Đọc công tắc bật/tắt Trợ lý AI từ bảng settings.
 * Dòng của chính trường được ưu tiên; không có thì dùng dòng chung (school_id null); không có nữa thì TẮT.
 * Chỉ giá trị kiểu "1", "true", "on", "yes" mới là bật; giá trị lạ hoặc rỗng coi là tắt.
 */
final class AiSettings
{
    public function isEnabled(int $schoolId): bool
    {
        $rows = Setting::query()
            ->where('setting_key', config('ai.enabled_key'))
            ->where(fn ($query) => $query->where('school_id', $schoolId)->orWhereNull('school_id'))
            ->get(['school_id', 'setting_value']);

        $row = $rows->firstWhere('school_id', $schoolId) ?? $rows->first();

        if ($row === null) {
            return false;
        }

        return filter_var($row->setting_value, FILTER_VALIDATE_BOOLEAN);
    }
}