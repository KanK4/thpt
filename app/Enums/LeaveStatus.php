<?php

namespace App\Enums;

/** Trạng thái đơn xin nghỉ. Chỉ đơn đang chờ mới được duyệt, từ chối hoặc rút. */
enum LeaveStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ duyệt',
            self::Approved => 'Đã duyệt',
            self::Rejected => 'Không duyệt',
            self::Cancelled => 'Đã rút',
        };
    }
}
