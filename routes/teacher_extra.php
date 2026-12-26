<?php

use App\Enums\Role;
use App\Http\Controllers\TeacherHomeroomContactController;
use App\Http\Controllers\TeacherHomeroomSummaryController;
use App\Http\Controllers\TeacherProgressController;
use App\Http\Controllers\TeacherSubjectHistoryController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tiện ích nhỏ cho giáo viên (ưu tiên 5). File này được nạp từ cuối routes/web.php
| nên chạy trong nhóm middleware web.
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // Tiến độ nhập, công bố điểm và so sánh các lớp cùng môn của chính giáo viên đăng nhập (chỉ đọc).
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->get('giao-vien/tien-do-diem', [TeacherProgressController::class, 'index'])
        ->name('teacher.progress.index');

    // Lịch sử sửa điểm của môn mình dạy cho một lớp: vai trò (EnsureRole) rồi quyền trên phân công (can:view,assignment). Chỉ đọc.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/mon-day/{assignment}')
        ->group(function () {
            Route::get('/lich-su-diem', [TeacherSubjectHistoryController::class, 'show'])
                ->middleware('can:view,assignment')
                ->name('teacher.subject.history')
                ->whereNumber('assignment');
        });

    // AI tóm tắt lớp chủ nhiệm.
    Route::middleware([EnsureRole::allow(Role::Teacher), 'can:manageHomeroom,schoolClass', 'throttle:6,1'])
        ->post('giao-vien/lop-chu-nhiem/{schoolClass}/tom-tat-ai', TeacherHomeroomSummaryController::class)
        ->name('teacher.homeroom.summary')
        ->whereNumber('schoolClass');

    // GVCN xem và duyệt đơn xin nghỉ của lớp chủ nhiệm.
    Route::middleware([EnsureRole::allow(Role::Teacher), 'can:manageHomeroom,schoolClass'])
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/don-nghi')
        ->controller(\App\Http\Controllers\TeacherHomeroomLeaveController::class)
        ->group(function () {
            Route::get('/', 'index')->name('teacher.homeroom.leave')->whereNumber('schoolClass');
            Route::post('/{leave}', 'decide')
                ->middleware('throttle:30,1')
                ->name('teacher.homeroom.leave.decide')
                ->whereNumber('schoolClass')
                ->whereNumber('leave');
        });

    // Danh sách liên lạc phụ huynh của lớp chủ nhiệm (xem và tải CSV): cùng hai lớp quyền như các trang GVCN khác. Chỉ đọc.
    Route::middleware(EnsureRole::allow(Role::Teacher))
        ->prefix('giao-vien/lop-chu-nhiem/{schoolClass}/lien-lac')
        ->name('teacher.homeroom.')
        ->controller(TeacherHomeroomContactController::class)
        ->group(function () {
            Route::get('/', 'show')
                ->middleware('can:manageHomeroom,schoolClass')
                ->name('contacts')
                ->whereNumber('schoolClass');
            Route::get('/tai-csv', 'csv')
                ->middleware(['can:manageHomeroom,schoolClass', 'throttle:20,1'])
                ->name('contacts.export')
                ->whereNumber('schoolClass');
        });
});

// Môn đánh giá bằng nhận xét: nhập và công bố Đạt / Chưa đạt.
Route::middleware(['auth', EnsureRole::allow(Role::Teacher), 'can:view,assignment'])
    ->prefix('giao-vien/mon-day/{assignment}/ket-qua')
    ->controller(\App\Http\Controllers\TeacherSubjectOutcomeController::class)
    ->group(function () {
        Route::get('/', 'show')->name('teacher.subject.outcomes')->whereNumber('assignment');
        Route::post('/', 'store')->middleware('throttle:30,1')->name('teacher.subject.outcomes.store')->whereNumber('assignment');
    });
