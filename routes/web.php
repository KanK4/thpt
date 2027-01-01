<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\AiSettingsController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\StudentImportController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationReadController;
use App\Http\Controllers\AdminUsernameController;
use App\Http\Controllers\ProfileAvatarController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentAiController;
use App\Http\Controllers\StudentAnalysisController;
use App\Http\Controllers\StudentCombinationController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentGoalController;
use App\Http\Controllers\StudentHomeworkController;
use App\Http\Controllers\StudentScoreController;
use App\Http\Controllers\StudentTimetableController;
use App\Http\Controllers\TeacherHomeworkNoticeController;
use App\Http\Controllers\TeacherScoreController;
use App\Http\Controllers\TeacherSubjectAnnouncementController;
use App\Http\Controllers\TeacherSubjectCommentController;
use App\Http\Controllers\TeacherSubjectExportController;
use App\Http\Controllers\TeacherSubjectStatsController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NotificationReadAllController;
use App\Http\Controllers\TeacherHomeroomAnnouncementController;
use App\Http\Controllers\TeacherHomeroomAttendanceController;
use App\Http\Controllers\TeacherHomeroomConductController;
use App\Http\Controllers\TeacherHomeroomCommentController;
use App\Http\Controllers\TeacherHomeroomController;
use App\Http\Controllers\TeacherHomeroomExportController;
use App\Http\Controllers\TeacherHomeroomLookupController;
use App\Http\Controllers\TeacherPeriodAttendanceController;
use App\Http\Controllers\TeacherScheduleController;
use App\Http\Controllers\TeacherStudentProfileController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    // Đổi mật khẩu tự nguyện: form nằm ở trang Cá nhân; GET /password/change chỉ chuyển hướng về đó.
    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', HomeController::class)->name('home');

    // Trang Cá nhân của mọi vai trò (chỉ cần đăng nhập).
    Route::get('/ca-nhan', ProfileController::class)->name('profile.show');

    Route::put('/ca-nhan/ten-dang-nhap', AdminUsernameController::class)
        ->middleware([EnsureRole::allow(Role::Admin), 'throttle:5,1'])
        ->name('profile.username.update');

    // Ảnh đại diện của mọi vai trò: chỉ xem, đổi, xóa ảnh của chính mình (không có id trên URL).
    Route::get('/ca-nhan/anh-dai-dien', [ProfileAvatarController::class, 'show'])->name('profile.avatar.show');
    Route::post('/ca-nhan/anh-dai-dien', [ProfileAvatarController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('profile.avatar.store');
    Route::delete('/ca-nhan/anh-dai-dien', [ProfileAvatarController::class, 'destroy'])
        ->middleware('throttle:20,1')
        ->name('profile.avatar.destroy');

    // Trang Thông báo: học sinh, phụ huynh, giáo viên. Admin chỉ gửi, không có hộp nhận.
    Route::middleware(EnsureRole::allow(Role::Student, Role::Guardian, Role::Teacher))->group(function () {
        Route::get('/thong-bao', NotificationController::class)->name('notifications.index');
        Route::post('/thong-bao/da-doc-tat-ca', NotificationReadAllController::class)
            ->middleware('throttle:20,1')
            ->name('notifications.read-all');
        Route::post('/thong-bao/{announcement}/da-doc', NotificationReadController::class)
            ->middleware('throttle:60,1')
            ->name('notifications.read')
            ->whereNumber('announcement');
    });

    // Phân quyền hai lớp: vai trò (EnsureRole) rồi quyền trên từng hồ sơ (can:view,student)
    Route::get('/hoc-sinh/{student}/tong-quan', StudentDashboardController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.dashboard');

    Route::get('/hoc-sinh/{student}/phan-tich', StudentAnalysisController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.analysis');

    Route::get('/hoc-sinh/{student}/ket-qua', \App\Http\Controllers\StudentResultController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.results');

    // AI gợi ý kế hoạch học tập / tóm tắt cho phụ huynh.
    Route::post('/hoc-sinh/{student}/phan-tich/goi-y-ai', \App\Http\Controllers\StudentPlanController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian),
            'can:view,student',
            'throttle:6,1',
        ])
        ->name('student.analysis.plan');

    Route::get('/hoc-sinh/{student}/chuyen-can', \App\Http\Controllers\StudentAttendanceController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.attendance');

    // Đơn xin nghỉ: phụ huynh gửi và rút; học sinh, phụ huynh, admin xem.
    Route::get('/hoc-sinh/{student}/don-nghi', [\App\Http\Controllers\StudentLeaveController::class, 'index'])
        ->middleware([EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin), 'can:view,student'])
        ->name('student.leave');
    Route::middleware([EnsureRole::allow(Role::Guardian), 'can:view,student', 'throttle:10,1'])
        ->prefix('/hoc-sinh/{student}/don-nghi')
        ->group(function () {
            Route::post('/', [\App\Http\Controllers\StudentLeaveController::class, 'store'])->name('student.leave.store');
            Route::delete('/{leave}', [\App\Http\Controllers\StudentLeaveController::class, 'destroy'])
                ->whereNumber('leave')
                ->name('student.leave.destroy');
        });

    Route::get('/hoc-sinh/{student}/thoi-khoa-bieu', StudentTimetableController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.timetable');

    Route::get('/hoc-sinh/{student}/bai-tap', StudentHomeworkController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.homework');

    // Giáo viên trả lời phụ huynh.
    Route::post('/giao-vien/tin-nhan/{announcement}/tra-loi', \App\Http\Controllers\TeacherReplyController::class)
        ->middleware([EnsureRole::allow(Role::Teacher), 'throttle:20,1'])
        ->name('teacher.messages.reply');

    // Học sinh nhắn GVCN; phụ huynh nhắn giáo viên của con.
    Route::middleware([EnsureRole::allow(Role::Student, Role::Guardian), 'can:view,student'])
        ->prefix('/hoc-sinh/{student}/nhan-giao-vien')
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\GuardianMessageController::class, 'index'])->name('student.messages');
            Route::post('/', [\App\Http\Controllers\GuardianMessageController::class, 'store'])
                ->middleware('throttle:5,1')
                ->name('student.messages.store');
        });

    // Đánh dấu đã làm bài: chỉ chính học sinh.
    Route::post('/hoc-sinh/{student}/bai-tap/{homework}/xong', \App\Http\Controllers\StudentHomeworkStatusController::class)
        ->middleware([EnsureRole::allow(Role::Student), 'can:manage,student', 'throttle:60,1'])
        ->whereNumber('homework')
        ->name('student.homework.done');

    Route::get('/hoc-sinh/{student}/diem', StudentScoreController::class)
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.scores');

    // Trợ lý AI: chỉ chính học sinh (xem lịch sử và gửi tin).
    Route::middleware([EnsureRole::allow(Role::Student), 'can:chat,student'])
        ->prefix('/hoc-sinh/{student}/tro-ly-ai')
        ->group(function () {
            Route::get('/', [StudentAiController::class, 'index'])->name('student.ai');
            Route::post('/', [StudentAiController::class, 'send'])
                ->middleware('throttle:'.config('ai.limits.throttle_per_minute').',1')
                ->name('student.ai.send');
            Route::delete('/', [StudentAiController::class, 'destroyAll'])
                ->middleware('throttle:20,1')
                ->name('student.ai.destroy-all');
            Route::delete('/{conversation}', [StudentAiController::class, 'destroy'])
                ->middleware('throttle:30,1')
                ->name('student.ai.destroy')
                ->whereNumber('conversation');
        });

    // Mục tiêu học kỳ: xem (học sinh, phụ huynh, admin) và ghi (chỉ chính học sinh).
    Route::get('/hoc-sinh/{student}/muc-tieu', [StudentGoalController::class, 'index'])
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.goals');

    Route::middleware([EnsureRole::allow(Role::Student), 'can:manage,student'])
        ->prefix('/hoc-sinh/{student}/muc-tieu')
        ->group(function () {
            Route::post('/', [StudentGoalController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('student.goals.store');
            Route::delete('/{goal}', [StudentGoalController::class, 'destroy'])
                ->middleware('throttle:30,1')
                ->name('student.goals.destroy')
                ->whereNumber('goal');
        });

    // Tổ hợp xét tuyển: xem (học sinh, phụ huynh, admin) và ghi (chỉ chính học sinh).
    Route::get('/hoc-sinh/{student}/to-hop', [StudentCombinationController::class, 'index'])
        ->middleware([
            EnsureRole::allow(Role::Student, Role::Guardian, Role::Admin),
            'can:view,student',
        ])
        ->name('student.combinations');

    Route::middleware([EnsureRole::allow(Role::Student), 'can:manage,student'])
        ->prefix('/hoc-sinh/{student}/to-hop')
        ->group(function () {
            Route::post('/', [StudentCombinationController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('student.combinations.store');
            Route::delete('/{choice}', [StudentCombinationController::class, 'destroy'])
                ->middleware('throttle:30,1')
                ->name('student.combinations.destroy')
                ->whereNumber('choice');
        });

    // Nhập điểm của giáo viên: vai trò (EnsureRole) rồi quyền trên từng phân công (can:view,assignment).
    // Quyền từng ô điểm do ScoreEntryService kiểm bằng ScorePolicy; quyền công bố và thu hồi công bố
    // do ScorePublishService kiểm bằng ScorePolicy.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/nhap-diem')
        ->name('teacher.scores.')
        ->controller(TeacherScoreController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');

            Route::middleware('can:view,assignment')->group(function () {
                Route::get('/{assignment}', 'show')->name('show')->whereNumber('assignment');
                Route::post('/{assignment}/diem', 'store')
                    ->middleware('throttle:120,1')
                    ->name('store')
                    ->whereNumber('assignment');
                Route::delete('/{assignment}/diem/{score}', 'destroy')
                    ->name('destroy')
                    ->whereNumber(['assignment', 'score']);

                Route::post('/{assignment}/cong-bo', 'publish')
                    ->middleware('throttle:30,1')
                    ->name('publish')
                    ->whereNumber('assignment');
                Route::get('/{assignment}/diem/{score}/thu-hoi', 'confirmUnpublish')
                    ->name('unpublish.form')
                    ->whereNumber(['assignment', 'score']);
                Route::post('/{assignment}/diem/{score}/thu-hoi', 'unpublish')
                    ->middleware('throttle:60,1')
                    ->name('unpublish')
                    ->whereNumber(['assignment', 'score']);
            });
        });

    // Phần chung cho giáo viên bộ môn: vai trò (EnsureRole) rồi quyền trên từng phân công giảng dạy
    // (can:view,assignment). Chỉ đọc, chỉ điểm đã công bố.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/mon-day/{assignment}')
        ->name('teacher.subject.')
        ->group(function () {
            Route::get('/thong-ke', [TeacherSubjectStatsController::class, 'show'])
                ->middleware('can:view,assignment')
                ->name('stats')
                ->whereNumber('assignment');

            Route::get('/thong-bao', [TeacherSubjectAnnouncementController::class, 'create'])
                ->middleware('can:view,assignment')
                ->name('announce')
                ->whereNumber('assignment');
            Route::post('/thong-bao', [TeacherSubjectAnnouncementController::class, 'store'])
                ->middleware(['can:view,assignment', 'throttle:10,1'])
                ->name('announce.store')
                ->whereNumber('assignment');

            Route::get('/tai-csv', [TeacherSubjectExportController::class, 'csv'])
                ->middleware(['can:view,assignment', 'throttle:20,1'])
                ->name('export')
                ->whereNumber('assignment');

            // Nhận xét môn (AI chỉ gợi ý, không tự lưu); SubjectCommentService kiểm lại quyền khi lưu.
            Route::get('/nhan-xet', [TeacherSubjectCommentController::class, 'show'])
                ->middleware('can:view,assignment')
                ->name('comments')
                ->whereNumber('assignment');
            Route::post('/nhan-xet', [TeacherSubjectCommentController::class, 'store'])
                ->middleware(['can:view,assignment', 'throttle:30,1'])
                ->name('comments.store')
                ->whereNumber('assignment');
            Route::post('/nhan-xet/goi-y', [TeacherSubjectCommentController::class, 'suggest'])
                ->middleware(['can:view,assignment', 'throttle:6,1'])
                ->name('comments.suggest')
                ->whereNumber('assignment');

            // Điểm danh theo tiết của giáo viên bộ môn (bổ sung cho điểm danh theo ngày của GVCN); PeriodAttendanceService kiểm lại khi lưu.
            Route::get('/diem-danh', [TeacherPeriodAttendanceController::class, 'show'])
                ->middleware('can:view,assignment')
                ->name('attendance')
                ->whereNumber('assignment');
            Route::post('/diem-danh', [TeacherPeriodAttendanceController::class, 'store'])
                ->middleware(['can:view,assignment', 'throttle:30,1'])
                ->name('attendance.store')
                ->whereNumber('assignment');

            // Hồ sơ một học sinh, CHỈ phần môn mình dạy (điểm, điểm danh tiết, nhận xét môn của phân công này).
            Route::get('/hoc-sinh/{studentId}', [TeacherStudentProfileController::class, 'subject'])
                ->middleware('can:view,assignment')
                ->name('student')
                ->whereNumber(['assignment', 'studentId']);
        });

    // Điểm danh tiết DẠY THAY: không cần phân công của lớp; PeriodAttendanceService::cover kiểm đúng người được giao.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/day-thay/{change}/diem-danh')
        ->controller(TeacherPeriodAttendanceController::class)
        ->group(function () {
            Route::get('/', 'showCover')->name('teacher.cover.attendance')->whereNumber('change');
            Route::post('/', 'storeCover')
                ->middleware('throttle:30,1')
                ->name('teacher.cover.attendance.store')
                ->whereNumber('change');
        });

    // Lịch dạy tuần của chính giáo viên đăng nhập (không có id giáo viên trên URL); mỗi ô dẫn tới điểm danh tiết của phân công tương ứng.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->get('giao-vien/lich-day', [TeacherScheduleController::class, 'index'])
        ->name('teacher.schedule.index');

    // Báo lịch bài tập và kiểm tra cho lớp: vai trò (EnsureRole); quyền tạo, sửa, xóa do
    // HomeworkNoticeService kiểm bằng HomeworkPolicy (sửa và xóa chỉ chính giáo viên đã tạo).
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/bao-lich')
        ->name('teacher.homework.')
        ->controller(TeacherHomeworkNoticeController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')
                ->middleware('throttle:30,1')
                ->name('store');
            Route::get('/{homework}/sua', 'edit')
                ->name('edit')
                ->whereNumber('homework');
            Route::put('/{homework}', 'update')
                ->middleware('throttle:30,1')
                ->name('update')
                ->whereNumber('homework');
            Route::delete('/{homework}', 'destroy')
                ->middleware('throttle:30,1')
                ->name('destroy')
                ->whereNumber('homework');
        });

    // Lớp chủ nhiệm: vai trò (EnsureRole) rồi quyền trên từng lớp (can:manageHomeroom,schoolClass).
    // GVCN là quyền suy ra từ dữ liệu (classes.homeroom_teacher_id), không phải vai trò riêng.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{schoolClass}', 'show')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('show')
                ->whereNumber('schoolClass');
            Route::get('/{schoolClass}/bang-diem', 'scores')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('scores')
                ->whereNumber('schoolClass');
        });

    // GVCN viết nhận xét học bạ chung (AI chỉ gợi ý, không tự lưu): cùng hai lớp quyền; HomeroomCommentService kiểm lại khi lưu.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/nhan-xet')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomCommentController::class)
        ->group(function () {
            Route::get('/', 'show')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('comments')
                ->whereNumber('schoolClass');
            Route::post('/', 'store')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:30,1'])
                ->name('comments.store')
                ->whereNumber('schoolClass');
            Route::post('/goi-y', 'suggest')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:6,1'])
                ->name('comments.suggest')
                ->whereNumber('schoolClass');
        });

    // GVCN xuất bảng điểm lớp (CSV) và in phiếu điểm cá nhân: cùng hai lớp quyền; chỉ đọc, chỉ điểm đã công bố.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomExportController::class)
        ->group(function () {
            Route::get('/bang-diem/tai-csv', 'scoresCsv')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:20,1'])
                ->name('scores.export')
                ->whereNumber('schoolClass');
            Route::get('/bang-diem/tai-xlsx', 'scoresXlsx')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:20,1'])
                ->name('scores.export-xlsx')
                ->whereNumber('schoolClass');
            Route::get('/phieu-diem/{studentId}', 'reportCard')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('report-card')
                ->whereNumber(['schoolClass', 'studentId']);
        });

    // GVCN gửi thông báo cho lớp chủ nhiệm: cùng hai lớp quyền; HomeroomAnnouncementService kiểm lại khi gửi.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/thong-bao')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomAnnouncementController::class)
        ->group(function () {
            Route::get('/', 'create')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('announce')
                ->whereNumber('schoolClass');
            Route::post('/', 'store')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:10,1'])
                ->name('announce.store')
                ->whereNumber('schoolClass');
        });

    // GVCN điểm danh theo ngày: cùng hai lớp quyền; AttendanceService kiểm lại quyền, ngày có tiết và thời hạn khi lưu.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/diem-danh')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomAttendanceController::class)
        ->group(function () {
            Route::get('/', 'show')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('attendance')
                ->whereNumber('schoolClass');
            Route::post('/', 'store')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:30,1'])
                ->name('attendance.store')
                ->whereNumber('schoolClass');
        });

    // GVCN đánh giá rèn luyện cuối học kỳ: cùng hai lớp quyền; ConductRatingService kiểm lại quyền, khóa điểm và cờ chốt khi ghi.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/ren-luyen')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomConductController::class)
        ->group(function () {
            Route::get('/', 'show')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('conduct')
                ->whereNumber('schoolClass');
            Route::post('/', 'store')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:30,1'])
                ->name('conduct.store')
                ->whereNumber('schoolClass');
            Route::post('/chot', 'publish')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:20,1'])
                ->name('conduct.publish')
                ->whereNumber('schoolClass');
            Route::post('/bo-chot', 'unpublish')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:20,1'])
                ->name('conduct.unpublish')
                ->whereNumber('schoolClass');
        });

    // GVCN tra cứu học sinh lớp chủ nhiệm (bộ lọc có cấu trúc; AI chỉ dịch câu hỏi thành bộ lọc): cùng hai lớp quyền; chỉ đọc.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/tra-cuu')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomLookupController::class)
        ->group(function () {
            Route::get('/', 'show')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('lookup')
                ->whereNumber('schoolClass');
            Route::post('/hoi', 'ask')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:10,1'])
                ->name('lookup.ask')
                ->whereNumber('schoolClass');
        });

    // GVCN xem hồ sơ đầy đủ một học sinh của lớp chủ nhiệm: cùng hai lớp quyền; chỉ đọc.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/hoc-sinh')
        ->name('teacher.homeroom.')
        ->controller(TeacherStudentProfileController::class)
        ->group(function () {
            Route::get('/{studentId}', 'homeroom')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('student')
                ->whereNumber(['schoolClass', 'studentId']);
        });

    // Khóa điểm học kỳ của quản trị trường: vai trò (EnsureRole) rồi quyền trên từng học kỳ
    // (can:lock/unlock,semester). Nghiệp vụ và nhật ký do SemesterLockService.
    Route::middleware(EnsureRole::allow(Role::Admin))
        ->prefix('quan-tri/hoc-ky')
        ->name('admin.semesters.')
        ->controller(SemesterController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');

            Route::post('/{semester}/khoa', 'lock')
                ->middleware(['can:lock,semester', 'throttle:20,1'])
                ->name('lock')
                ->whereNumber('semester');
            Route::post('/{semester}/mo-khoa', 'unlock')
                ->middleware(['can:unlock,semester', 'throttle:20,1'])
                ->name('unlock')
                ->whereNumber('semester');
        });

    // Bật và tắt Trợ lý AI của quản trị trường: vai trò (EnsureRole); quyền theo trường và nhật ký do AiToggleService.
    Route::middleware(EnsureRole::allow(Role::Admin))
        ->prefix('quan-tri/tro-ly-ai')
        ->name('admin.ai.')
        ->controller(AiSettingsController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'update')
                ->middleware('throttle:20,1')
                ->name('update');
        });

    // Nhập danh sách học sinh từ CSV (tải lên, xem trước, xác nhận và tải kết quả): vai trò (EnsureRole); quyền theo trường do controller.
    Route::middleware(EnsureRole::allow(Role::Admin))
        ->prefix('quan-tri/hoc-sinh/nhap-danh-sach')
        ->name('admin.students.import.')
        ->controller(StudentImportController::class)
        ->group(function () {
            Route::get('/', 'create')->name('create');
            Route::post('/', 'store')
                ->middleware('throttle:20,1')
                ->name('store');
            Route::get('/xem-truoc', 'preview')->name('preview');
            Route::post('/xac-nhan', 'confirm')
                ->middleware('throttle:5,1')
                ->name('confirm');
            Route::get('/ket-qua', 'result')->name('result');
            Route::get('/ket-qua/tai-csv', 'download')->name('download');
            Route::get('/mau', 'template')->name('template');
            Route::get('/mau-excel', 'templateXlsx')->name('template.xlsx');
        });
});
require __DIR__.'/teacher_extra.php';
require __DIR__.'/admin_extra.php';

require __DIR__.'/school.php';
