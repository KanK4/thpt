<?php

use App\Enums\Role;
use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AnalysisController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\ClassController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ParentController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\TimetableClassController;
use App\Http\Controllers\Admin\TimetableImportController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TimetableTeacherController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Các trang quản trị bổ sung. File này được nạp từ cuối routes/web.php
| (dòng: require __DIR__.'/admin_extra.php';) nên chạy trong nhóm middleware web.
| Các việc sau (thời khóa biểu, thông báo...) sẽ thêm tiếp vào file này.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureRole::allow(Role::Admin)])->prefix('quan-tri')->group(function () {
    // Tổng quan quản trị (Việc 3).
    Route::get('/', DashboardController::class)->name('admin.dashboard');

    // Theo dõi chuyên cần và đơn xin nghỉ toàn trường (chỉ đọc).
    Route::get('/chuyen-can', [\App\Http\Controllers\Admin\AttendanceOverviewController::class, 'index'])->name('admin.attendance.index');

    // Phân tích học tập toàn trường và AI tóm tắt.
    Route::prefix('phan-tich')->name('admin.analysis.')->controller(AnalysisController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/tom-tat', 'summary')->middleware('throttle:6,1')->name('summary');
    });

    // Nhập giáo viên từ Excel/CSV (tải lên, xem trước, xác nhận).
    Route::prefix('giao-vien/nhap-danh-sach')->name('admin.teacher-import.')->controller(\App\Http\Controllers\Admin\TeacherImportController::class)->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::get('/xem-truoc', 'preview')->name('preview');
        Route::post('/xac-nhan', 'confirm')->middleware('throttle:5,1')->name('confirm');
        Route::get('/mau-excel', 'template')->name('template');
    });

    // Giáo viên: danh sách, thêm (một hoặc nhiều), cấp lại mật khẩu, tạm khóa / mở lại.
    Route::prefix('giao-vien')->name('admin.teachers.')->controller(TeacherController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::get('/{teacher}/sua', 'edit')->name('edit')->whereNumber('teacher');
        Route::post('/{teacher}/dat-lai-mat-khau', 'resetPassword')->middleware('throttle:20,1')->name('reset')->whereNumber('teacher');
        Route::post('/{teacher}/sua', 'update')->middleware('throttle:30,1')->name('update')->whereNumber('teacher');
        Route::post('/{teacher}/trang-thai', 'toggle')->middleware('throttle:30,1')->name('toggle')->whereNumber('teacher');
    });

    // Phụ huynh: danh sách theo học sinh, tạo tài khoản còn thiếu, cấp lại mật khẩu, tạm khóa / mở lại.
    Route::prefix('phu-huynh')->name('admin.parents.')->controller(ParentController::class)->group(function () {
        Route::post('/gan', 'link')->middleware('throttle:20,1')->name('link');
        Route::post('/{student}/go', 'unlink')->middleware('throttle:20,1')->name('unlink')->whereNumber('student');
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
        Route::post('/{student}/dat-lai-mat-khau', 'resetPassword')->middleware('throttle:20,1')->name('reset')->whereNumber('student');
        Route::post('/{student}/trang-thai', 'toggle')->middleware('throttle:30,1')->name('toggle')->whereNumber('student');
    });

    // Học sinh lẻ: danh sách, thêm một, sửa, cho nghỉ học / đi học lại, xuất CSV (Việc 10).
    Route::prefix('hoc-sinh')->name('admin.students.manage.')->controller(StudentController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
        Route::get('/xuat', 'export')->middleware('throttle:20,1')->name('export');
        Route::get('/{student}/sua', 'edit')->name('edit')->whereNumber('student');
        Route::post('/{student}', 'update')->middleware('throttle:30,1')->name('update')->whereNumber('student');
        Route::post('/{student}/nghi-hoc', 'withdraw')->middleware('throttle:30,1')->name('withdraw')->whereNumber('student');
        Route::post('/{student}/hoc-lai', 'restore')->middleware('throttle:30,1')->name('restore')->whereNumber('student');
    });

    // Gửi thông báo: cả trường, theo vai trò hoặc theo lớp (Việc 4).
    Route::prefix('thong-bao')->name('admin.announcements.')->controller(AnnouncementController::class)->group(function () {
        Route::get('/', 'create')->name('create');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
    });

    // Thời khóa biểu lớp: lưới tuần, xếp tiết, sao chép giữa học kỳ, xuất và nhập CSV (Việc 5).
    Route::prefix('thoi-khoa-bieu/lop')->name('admin.timetable.classes.')->group(function () {
        Route::controller(TimetableClassController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/tiet', 'save')->middleware('throttle:120,1')->name('save');
            Route::delete('/tiet', 'clear')->middleware('throttle:120,1')->name('clear');
            Route::post('/sao-chep', 'copy')->middleware('throttle:10,1')->name('copy');
            Route::get('/xuat', 'export')->name('export');
        });
        Route::controller(TimetableImportController::class)->prefix('nhap')->group(function () {
            Route::get('/', 'create')->name('import');
            Route::post('/', 'preview')->middleware('throttle:20,1')->name('import.preview');
            Route::post('/xac-nhan', 'confirm')->middleware('throttle:10,1')->name('import.confirm');
            Route::get('/mau', 'template')->name('import.template');
            Route::get('/mau-excel', 'templateXlsx')->name('import.template.xlsx');
        });
    });

    // Thời khóa biểu giáo viên: tổng hợp từ thời khóa biểu lớp (Việc 6).
    Route::get('thoi-khoa-bieu/giao-vien', TimetableTeacherController::class)->name('admin.timetable.teachers.index');

    // Lớp và phân công giảng dạy (Việc 7).
    Route::prefix('lop')->name('admin.classes.')->controller(ClassController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:30,1')->name('store');
        Route::post('/{class}/doi-ten', 'rename')->middleware('throttle:30,1')->name('rename')->whereNumber('class');
        Route::delete('/{class}', 'destroy')->middleware('throttle:30,1')->name('destroy')->whereNumber('class');
        Route::post('/{class}/chu-nhiem', 'homeroom')->middleware('throttle:60,1')->name('homeroom')->whereNumber('class');
        Route::post('/{class}/phan-cong', 'assignments')->middleware('throttle:60,1')->name('assignments')->whereNumber('class');
        Route::post('/{class}/chuyen-lop', 'transfer')->middleware('throttle:30,1')->name('transfer')->whereNumber('class');
    });

    // Danh mục: môn học, tiết học, phòng học (Việc 13).
    Route::prefix('danh-muc')->name('admin.catalog.')->controller(CatalogController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/mau', 'preset')->middleware('throttle:10,1')->name('preset');
        Route::post('/mon', 'storeSubject')->middleware('throttle:60,1')->name('subjects.store');
        Route::post('/mon/{subject}', 'updateSubject')->middleware('throttle:60,1')->name('subjects.update')->whereNumber('subject');
        Route::post('/mon/{subject}/xoa', 'destroySubject')->middleware('throttle:30,1')->name('subjects.destroy')->whereNumber('subject');
        Route::post('/tiet', 'storePeriod')->middleware('throttle:60,1')->name('periods.store');
        Route::post('/tiet/{period}', 'updatePeriod')->middleware('throttle:60,1')->name('periods.update')->whereNumber('period');
        Route::post('/tiet/{period}/xoa', 'destroyPeriod')->middleware('throttle:30,1')->name('periods.destroy')->whereNumber('period');
        Route::post('/phong', 'storeRoom')->middleware('throttle:60,1')->name('rooms.store');
        Route::post('/phong/{room}', 'updateRoom')->middleware('throttle:60,1')->name('rooms.update')->whereNumber('room');
        Route::post('/phong/{room}/xoa', 'destroyRoom')->middleware('throttle:30,1')->name('rooms.destroy')->whereNumber('room');
    });

    // Cấp lại mật khẩu học sinh, lên lớp, thay đổi lịch theo ngày (Việc 14).
    Route::post('hoc-sinh/{student}/dat-lai-mat-khau', \App\Http\Controllers\Admin\StudentPasswordController::class)->middleware('throttle:20,1')->name('admin.students.manage.reset')->whereNumber('student');
    Route::controller(\App\Http\Controllers\Admin\PromotionController::class)->prefix('len-lop')->name('admin.promotion.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
    });
    Route::controller(\App\Http\Controllers\Admin\TimetableChangeController::class)->prefix('thay-doi-lich')->name('admin.changes.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:60,1')->name('store');
        Route::delete('/{change}', 'destroy')->middleware('throttle:60,1')->name('destroy')->whereNumber('change');
    });

    // Nhật ký hoạt động (Việc 8).
    Route::get('nhat-ky', ActivityController::class)->name('admin.activity.index');

    // Năm học và học kỳ (Việc 9).
    Route::prefix('nam-hoc')->name('admin.years.')->controller(AcademicYearController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
        Route::post('/{year}/hien-tai', 'setCurrent')->middleware('throttle:10,1')->name('current')->whereNumber('year');
        Route::post('/hoc-ky/{semester}', 'updateSemester')->middleware('throttle:30,1')->name('semester')->whereNumber('semester');
    });
});
