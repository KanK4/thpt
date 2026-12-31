<!DOCTYPE html>
<html lang="vi" class="no-js">
<head>
<meta charset="utf-8">
{{-- Gỡ no-js trước khi vẽ, nếu để shell.js gỡ sau thì menu co từ toàn màn hình lại, trang bị giật --}}
<script>document.documentElement.classList.remove('no-js')</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Cổng học tập') · {{ $tenTruong ?? 'THPT ABC' }}</title>
@include('partials.favicon')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<meta name="color-scheme" content="light dark">
<link rel="stylesheet" href="{{ asset('css/design.css') }}">
<link rel="stylesheet" href="{{ asset('css/shell.css') }}">
<link rel="stylesheet" href="{{ asset('css/student.css') }}">
@stack('styles')
<link rel="stylesheet" href="{{ asset('css/toast.css') }}">
<script src="{{ asset('js/ui.js') }}"></script>
<script src="{{ asset('js/shell.js') }}" defer></script>
<script src="{{ asset('js/toast.js') }}" defer></script>
</head>
<body>
@php
    // Menu chia nhóm giống khu quản trị: [tên hiển thị, icon, tên route].
    // Route của học sinh cần hồ sơ ($student do controller truyền vào view).
    $groups = [
        'Tổng quan' => [
            ['Tổng quan', 'home', 'student.dashboard'],
            ['Phân tích', 'chart', 'student.analysis'],
        ],
        'Học tập' => [
            ['Điểm học tập', 'book', 'student.scores'],
            ['Kết quả & nhận xét', 'trophy', 'student.results'],
            ['Mục tiêu', 'target', 'student.goals'],
            ['Tổ hợp xét tuyển', 'cap', 'student.combinations'],
            ['Trợ lý AI', 'ai', 'student.ai'],
        ],
        'Lịch' => [
            ['Thời khóa biểu', 'cal', 'student.timetable'],
            ['Lịch bài tập & kiểm tra', 'task', 'student.homework'],
        ],
        'Nhà trường' => [
            ['Chuyên cần', 'check', 'student.attendance'],
            ['Đơn xin nghỉ', 'mail', 'student.leave'],
            ['Nhắn giáo viên', 'mail', 'student.messages'],
        ],
        'Tài khoản' => [
            ['Cá nhân', 'user', 'profile.show'],
        ],
    ];

    // Khối người dùng: luôn là NGƯỜI ĐĂNG NHẬP. $d['student'] là học sinh đang xem (có thể là con của phụ huynh).
    $user = auth()->user();
    $viewed = $d['student'];
    $isOwner = $user->hasRole(\App\Enums\Role::Student);

    $words = preg_split('/\s+/u', trim($user->full_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = $words === []
        ? ''
        : mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr($words[array_key_last($words)], 0, 1) : ''));

    $meSub = $isOwner ? $viewed['code'].' · '.$viewed['class'] : 'Xem: '.$viewed['name'];
    $meLabel = $isOwner
        ? 'Hồ sơ: '.$user->full_name.', '.$viewed['code'].', lớp '.$viewed['class']
        : 'Hồ sơ: '.$user->full_name.', đang xem '.$viewed['name'];
@endphp
@include('partials.icons')
@include('admin.partials.icons')

<a class="skip" href="#main">Bỏ qua menu, đến nội dung chính</a>

<div class="adm-shell" id="adm-shell">
  <script>try{if(localStorage.getItem('adm.side.collapsed')==='1'&&innerWidth>=1100)document.getElementById('adm-shell').classList.add('is-collapsed')}catch(e){}</script>
  <div class="adm-scrim" data-nav-close hidden></div>

  <aside class="adm-side" id="adm-side" aria-label="Thanh điều hướng">
    <div class="adm-side-top">
      <a class="adm-brand" href="{{ route('student.dashboard', $student) }}">
        <span class="adm-brand-mark" aria-hidden="true">@if (! empty($logoTruong))<img src="{{ $logoTruong }}" alt="" class="school-logo">@else<svg class="i"><use href="#cap"/></svg>@endif</span>
        <span class="adm-brand-text">
          <span class="adm-brand-title">{{ $tenTruong ?? 'THPT ABC' }}</span>
          <span class="adm-brand-sub">Cổng học tập</span>
        </span>
      </a>
      <button type="button" class="adm-iconbtn adm-side-close" data-nav-close aria-label="Đóng menu">
        <svg class="i" aria-hidden="true"><use href="#a-close"/></svg>
      </button>
    </div>

    <nav class="adm-nav" aria-label="Menu chính">
      @foreach ($groups as $title => $items)
        <p class="adm-nav-title">{{ $title }}</p>
        @foreach ($items as [$label, $icon, $route])
          @continue($route === 'student.ai' && ! $isOwner)
          @continue($route === 'student.messages' && ! $isOwner && ! auth()->user()->hasRole(\App\Enums\Role::Guardian))
          <a class="adm-nav-link" title="{{ $label }}" href="{{ $route === 'profile.show' ? route($route) : route($route, $student) }}" @if (request()->routeIs($route)) aria-current="page" @endif>
            <svg class="i" aria-hidden="true"><use href="#{{ $icon }}"/></svg><span>{{ $label }}</span>
          </a>
        @endforeach
      @endforeach
    </nav>

    <button type="button" class="adm-collapse" id="adm-collapse" aria-pressed="false">
      <svg class="i" aria-hidden="true"><use href="#a-chev"/></svg><span>Thu gọn menu</span>
    </button>
  </aside>

<div class="adm-main">
<header class="adm-header">
  <button type="button" class="adm-iconbtn adm-burger" data-nav-open aria-controls="adm-side" aria-expanded="false" aria-label="Mở menu">
    <svg class="i" aria-hidden="true"><use href="#a-menu"/></svg>
  </button>
  <a class="adm-top-brand" href="{{ route('student.dashboard', $student) }}">{{ $tenTruong ?? 'THPT ABC' }}</a>
  <p class="adm-crumb">@yield('title', 'Cổng học tập')</p>
  <div class="adm-tools">
  @include('partials.theme-toggle')
  @unless ($user->hasRole(\App\Enums\Role::Admin))
  <a class="bell" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif aria-label="Thông báo, {{ $d['notifications'] }} chưa đọc"><svg class="i" aria-hidden="true"><use href="#bell"/></svg>@if ($d['notifications'] > 0)<span class="n" aria-hidden="true">{{ $d['notifications'] }}</span>@endif</a>
  @endunless
  <details class="me-menu">
    <summary class="me" aria-label="{{ $meLabel }}">@include('partials.avatar', ['user' => $user, 'initials' => $initials, 'class' => 'av', 'px' => 36])<div><b>{{ $user->full_name }}</b><small>{{ $meSub }}</small></div><svg class="i chev" aria-hidden="true"><use href="#chev"/></svg></summary>
    <ul class="me-list">
      <li><a href="{{ route('profile.show') }}">Cá nhân</a></li>
      <li><a href="{{ route('profile.show') }}#doi-mat-khau">Đổi mật khẩu</a></li>
      <li>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit">Đăng xuất</button>
        </form>
      </li>
    </ul>
  </details>
  </div>
</header>

<main id="main">
  @if ($user->hasRole(\App\Enums\Role::Guardian))
    @php
        session(['child_id' => $student->id]);
        $kids = \App\Models\Student::query()->where('parent_user_id', $user->id)->orderBy('student_code')->get();
    @endphp
    @if ($kids->count() > 1)
      <link rel="stylesheet" href="{{ asset('css/extras.css') }}">
      <nav class="kids" aria-label="Chọn con">
        @foreach ($kids as $kid)
          <a href="{{ request()->route()->hasParameter('student') ? route(request()->route()->getName(), $kid) : route('student.dashboard', $kid) }}" @if ($kid->is($student)) aria-current="true" @endif>{{ $kid->full_name }}</a>
        @endforeach
      </nav>
    @endif
  @endif
  @if ($user->hasRole(\App\Enums\Role::Admin))
    <link rel="stylesheet" href="{{ asset('css/extras.css') }}">
    <div class="adm-view">
      <span>Đang xem hồ sơ <b>{{ $viewed['name'] }}</b> với quyền quản trị (chỉ xem).</span>
      <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('admin.students.manage.index') }}">Về danh sách học sinh</a>
    </div>
  @endif
  @yield('content')
</main>
</div>
</div>

@stack('scripts')
<link rel="stylesheet" href="{{ asset('css/vi-date.css') }}">
<script src="{{ asset('js/vi-date.js') }}" defer></script>
</body>
</html>