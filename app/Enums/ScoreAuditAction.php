<?php

namespace App\Enums;

/**
 * Tên hành động ghi trong score_audit_logs.action (cột chuỗi, tối đa 20 ký tự).
 */
enum ScoreAuditAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Published = 'published';
    case Unpublished = 'unpublished';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Tạo điểm',
            self::Updated => 'Sửa điểm',
            self::Deleted => 'Xóa điểm',
            self::Published => 'Công bố',
            self::Unpublished => 'Thu hồi công bố',
        };
    }
}
