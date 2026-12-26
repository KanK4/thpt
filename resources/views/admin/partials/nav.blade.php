{{--
  Menu quản trị (thanh bên). Muốn thêm trang mới chỉ cần thêm một dòng vào nhóm phù hợp trong $groups:
  [tên route, mẫu route để đánh dấu đang chọn, nhãn, biểu tượng].
  Dòng nào có route chưa tồn tại sẽ tự bị bỏ qua nên không gây lỗi; nhóm rỗng tự ẩn.
--}}
@php
    $groups = [
        'Tổng quan' => [
            ['admin.dashboard', 'admin.dashboard', 'Tổng quan', 'a-home'],
            ['admin.analysis.index', 'admin.analysis.*', 'Phân tích học tập', 'a-chart'],
        ],
        'Học vụ' => [
            ['admin.attendance.index', 'admin.attendance.*', 'Chuyên cần và đơn nghỉ', 'a-check'],
            ['admin.semesters.index', 'admin.semesters.*', 'Khóa điểm học kỳ', 'a-lock'],
            ['admin.classes.index', 'admin.classes.*', 'Lớp và phân công', 'a-users'],
            ['admin.timetable.classes.index', 'admin.timetable.classes.*', 'Thời khóa biểu lớp', 'a-sem'],
            ['admin.timetable.teachers.index', 'admin.timetable.teachers.*', 'Thời khóa biểu giáo viên', 'a-clock'],
            ['admin.changes.index', 'admin.changes.*', 'Nghỉ, dạy thay, đổi phòng', 'a-clock'],
            ['admin.promotion.index', 'admin.promotion.*', 'Lên lớp', 'a-upload'],
        ],
        'Danh mục' => [
            ['admin.catalog.index', 'admin.catalog.*', 'Môn học, tiết, phòng', 'a-grid'],
        ],
        'Năm học' => [
            ['admin.years.index', 'admin.years.*', 'Năm học và học kỳ', 'a-sem'],
        ],
        'Tài khoản' => [
            ['admin.students.import.create', 'admin.students.import.*', 'Nhập học sinh', 'a-upload'],
            ['admin.students.manage.index', 'admin.students.manage.*', 'Học sinh', 'a-users'],
            ['admin.parents.index', 'admin.parents.*', 'Phụ huynh', 'a-users'],
            ['admin.teacher-import.create', 'admin.teacher-import.*', 'Nhập giáo viên', 'a-upload'],
            ['admin.teachers.index', 'admin.teachers.*', 'Giáo viên', 'cap'],
        ],
        'Truyền thông' => [
            ['admin.announcements.create', 'admin.announcements.*', 'Gửi thông báo', 'a-bell'],
        ],
        'Hệ thống' => [
            ['admin.school.edit', 'admin.school.*', 'Thông tin trường', 'cap'],
            ['admin.ai.index', 'admin.ai.*', 'Trợ lý AI', 'ai'],
            ['admin.activity.index', 'admin.activity.*', 'Nhật ký hoạt động', 'a-log'],
        ],
    ];
    $routeExists = fn (string $name): bool => \Illuminate\Support\Facades\Route::has($name);
@endphp
<nav class="adm-nav" id="adm-nav" aria-label="Menu quản trị">
  @foreach ($groups as $title => $items)
    @php $items = array_values(array_filter($items, fn ($it) => $routeExists($it[0]))); @endphp
    @continue($items === [])
    <p class="adm-nav-title">{{ $title }}</p>
    @foreach ($items as [$route, $pattern, $label, $icon])
      <a class="adm-nav-link" href="{{ route($route) }}" title="{{ $label }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
        <svg class="i" aria-hidden="true"><use href="#{{ $icon }}"/></svg><span>{{ $label }}</span>
      </a>
    @endforeach
  @endforeach
</nav>
