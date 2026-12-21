<?php

namespace App\Services\Timetable;

use RuntimeException;

/** Xếp tiết bị từ chối vì trùng lịch giáo viên hoặc phòng. Thông điệp đã là tiếng Việt, hiện thẳng cho người dùng. */
final class TimetableConflictException extends RuntimeException {}
