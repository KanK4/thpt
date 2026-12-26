<?php

namespace App\Enums;

/**
 * Tên hành động ghi trong activity_logs.action (cột chuỗi, tối đa 50 ký tự).
 * Thêm giá trị mới khi có thẻ nhiệm vụ cần ghi nhật ký hoạt động.
 */
enum ActivityAction: string
{
    case SemesterLocked = 'semester.locked';
    case SemesterUnlocked = 'semester.unlocked';
    case AiEnabled = 'ai.enabled';
    case AiDisabled = 'ai.disabled';
    case StudentsImported = 'students.imported';
    case CatalogChanged = 'catalog.changed';
    case StudentCreated = 'student.created';
    case StudentUpdated = 'student.updated';
    case StudentWithdrawn = 'student.withdrawn';
    case StudentRestored = 'student.restored';
    case TeachersCreated = 'teachers.created';
    case ParentCreated = 'parent.created';
    case ParentLinked = 'parent.linked';
    case ParentUnlinked = 'parent.unlinked';
    case PasswordReset = 'user.password_reset';
    case UserActivated = 'user.activated';
    case UserDeactivated = 'user.deactivated';
    case AnnouncementSent = 'admin.announcement_sent';
    case TimetableSlotSet = 'timetable.slot_set';
    case TimetableSlotCleared = 'timetable.slot_cleared';
    case TimetableImported = 'timetable.imported';
    case TimetableCopied = 'timetable.copied';
    case ClassChanged = 'class.changed';
    case TeacherUpdated = 'teacher.updated';
    case YearCreated = 'year.created';
    case YearSetCurrent = 'year.set_current';
    case SemesterDatesChanged = 'semester.dates_changed';
    case SubjectAnnouncementSent = 'subject_announcement_sent';
    case SubjectCommentSaved = 'subject_comment_saved';
    case PeriodAttendanceSaved = 'period_attendance_saved';
    case AttendanceSaved = 'attendance_saved';
    case HomeroomCommentSaved = 'homeroom_comment_saved';
    case ConductSaved = 'conduct_saved';
    case ConductPublished = 'conduct_published';
    case ConductUnpublished = 'conduct_unpublished';

    public function label(): string
    {
        return match ($this) {
            self::SemesterLocked => 'Khóa điểm học kỳ',
            self::SemesterUnlocked => 'Mở khóa điểm học kỳ',
            self::AiEnabled => 'Bật Trợ lý AI',
            self::AiDisabled => 'Tắt Trợ lý AI',
            self::StudentsImported => 'Nhập danh sách học sinh',
            self::CatalogChanged => 'Sửa danh mục môn, tiết, phòng',
            self::StudentCreated => 'Thêm học sinh',
            self::StudentUpdated => 'Sửa thông tin học sinh',
            self::StudentWithdrawn => 'Cho học sinh nghỉ học',
            self::StudentRestored => 'Cho học sinh đi học lại',
            self::TeachersCreated => 'Thêm giáo viên',
            self::ParentCreated => 'Thêm tài khoản phụ huynh',
            self::ParentLinked => 'Gắn học sinh vào phụ huynh',
            self::ParentUnlinked => 'Gỡ học sinh khỏi phụ huynh',
            self::PasswordReset => 'Cấp lại mật khẩu',
            self::UserActivated => 'Mở lại tài khoản',
            self::UserDeactivated => 'Tạm khóa tài khoản',
            self::AnnouncementSent => 'Gửi thông báo',
            self::TimetableSlotSet => 'Xếp tiết thời khóa biểu',
            self::TimetableSlotCleared => 'Bỏ tiết thời khóa biểu',
            self::TimetableImported => 'Nhập thời khóa biểu từ tệp',
            self::TimetableCopied => 'Sao chép thời khóa biểu giữa học kỳ',
            self::TeacherUpdated => 'Sửa thông tin giáo viên',
            self::ClassChanged => 'Thay đổi lớp và phân công',
            self::YearCreated => 'Tạo năm học',
            self::YearSetCurrent => 'Đổi năm học hiện tại',
            self::SemesterDatesChanged => 'Sửa ngày học kỳ',
            self::SubjectAnnouncementSent => 'Gửi thông báo môn học',
            self::SubjectCommentSaved => 'Lưu nhận xét môn học',
            self::PeriodAttendanceSaved => 'Lưu điểm danh theo tiết',
            self::AttendanceSaved => 'Lưu chuyên cần',
            self::HomeroomCommentSaved => 'Lưu nhận xét chủ nhiệm',
            self::ConductSaved => 'Lưu đánh giá rèn luyện',
            self::ConductPublished => 'Công bố đánh giá rèn luyện',
            self::ConductUnpublished => 'Hủy công bố đánh giá rèn luyện',
        };
    }
}