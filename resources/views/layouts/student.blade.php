<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Cổng học tập') · {{ $tenTruong ?? 'THPT ABC' }}</title>
@if (! empty($logoTruong))<link rel="icon" type="image/png" href="{{ $logoTruong }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<meta name="color-scheme" content="light dark">
<link rel="stylesheet" href="{{ asset('css/design.css') }}">
<link rel="stylesheet" href="{{ asset('css/student.css') }}">
<script src="{{ asset('js/ui.js') }}"></script>
</head>
<body>
@php
    // Mục menu: [tên hiển thị, icon, tên route (null = chưa làm)]
    // Route 'student.dashboard' cần hồ sơ học sinh ($student do controller truyền vào view).
    $menu = [
        ['Tổng quan', 'home', 'student.dashboard'],
        ['Thời khóa biểu', 'cal', 'student.timetable'],
        ['Điểm học tập', 'book', 'student.scores'],
        ['Kết quả & nhận xét', 'trophy', 'student.results'],
        ['Chuyên cần', 'check', 'student.attendance'],
        ['Đơn xin nghỉ', 'mail', 'student.leave'],
        ['Phân tích', 'chart', 'student.analysis'],
        ['Lịch bài tập & kiểm tra', 'task', 'student.homework'],
        ['Mục tiêu', 'target', 'student.goals'],
        ['Tổ hợp xét tuyển', 'cap', 'student.combinations'],
        ['Trợ lý AI', 'ai', 'student.ai'],
        ['Cá nhân', 'user', 'profile.show'],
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

<a class="skip" href="#main">Bỏ qua menu, đến nội dung chính</a>
<div class="app">
<nav class="side" aria-label="Menu chính">
  <div class="brand"><span class="logo" aria-hidden="true">@if (! empty($logoTruong))<img src="{{ $logoTruong }}" alt="" class="school-logo">@else <svg class="i"><use href="#cap"/></svg> @endif</span><div><b>{{ $tenTruong ?? 'THPT ABC' }}</b><small>Cổng học tập</small></div></div>
  <ul>
    @foreach ($menu as [$label, $icon, $route])
      @continue($route === 'student.ai' && ! $isOwner)
      @php
          $url = $route === null ? '#' : ($route === 'profile.show' ? route($route) : route($route, $student));
      @endphp
      <li><a href="{{ $url }}" @if ($route && request()->routeIs($route)) aria-current="page" @endif><svg class="i" aria-hidden="true"><use href="#{{ $icon }}"/></svg><span class="lbl">{{ $label }}</span></a></li>
    @endforeach
    <li class="out">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"><svg class="i" aria-hidden="true"><use href="#out"/></svg><span class="lbl">Đăng xuất</span></button>
      </form>
    </li>
  </ul>
</nav>

<div class="col">
<header class="tb">
  <span class="tb-brand"><span class="logo" aria-hidden="true" style="width:34px;height:34px;border-radius:10px">@if (! empty($logoTruong))<img src="{{ $logoTruong }}" alt="" class="school-logo">@else <svg class="i" style="width:18px;height:18px"><use href="#cap"/></svg> @endif</span>{{ $tenTruong ?? 'THPT ABC' }}</span>
  @include('partials.theme-toggle')
  <a class="bell" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif aria-label="Thông báo, {{ $d['notifications'] }} chưa đọc"><svg class="i" aria-hidden="true"><use href="#bell"/></svg>@if ($d['notifications'] > 0)<span class="n" aria-hidden="true">{{ $d['notifications'] }}</span>@endif</a>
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
</header>

<main id="main">
  @yield('content')
</main>
</div>
</div>

@stack('scripts')
</body>
</html>