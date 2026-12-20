{{--
  Menu quản trị. Muốn thêm trang mới chỉ cần thêm một dòng vào $items:
  [tên route, mẫu route để đánh dấu đang chọn, nhãn, biểu tượng].
  Dòng nào có route chưa tồn tại sẽ tự bị bỏ qua nên không gây lỗi.
--}}
@php
    $items = [
        ['admin.semesters.index', 'admin.semesters.*', 'Khóa điểm học kỳ', 'a-lock'],
        ['admin.ai.index', 'admin.ai.*', 'Trợ lý AI', 'ai'],
        ['admin.students.import.create', 'admin.students.import.*', 'Nhập học sinh', 'a-upload'],
        ['admin.teachers.index', 'admin.teachers.*', 'Giáo viên', 'cap'],
        ['admin.parents.index', 'admin.parents.*', 'Phụ huynh', 'a-users'],
    ];
@endphp
<nav class="adm-nav" aria-label="Menu quản trị">
  @foreach ($items as [$route, $pattern, $label, $icon])
    @if (\Illuminate\Support\Facades\Route::has($route))
      <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
        <svg class="i" aria-hidden="true"><use href="#{{ $icon }}"/></svg>{{ $label }}
      </a>
    @endif
  @endforeach
</nav>
