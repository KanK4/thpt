<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Cổng học tập') · THPT ABC</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/student.css') }}">
</head>
<body>
@php
    // Mục menu: [tên hiển thị, icon, tên route (null = chưa làm)]
    // Route 'student.dashboard' cần hồ sơ học sinh ($student do controller truyền vào view).
    $menu = [
        ['Tổng quan', 'home', 'student.dashboard'],
        ['Thời khóa biểu', 'cal', null],
        ['Điểm học tập', 'book', null],
        ['Phân tích', 'chart', null],
        ['Bài tập', 'task', null],
        ['Mục tiêu', 'target', null],
        ['Tổ hợp xét tuyển', 'cap', null],
        ['Trợ lý AI', 'ai', null],
        ['Cá nhân', 'user', null],
    ];
    $me = $d['student']; // giai đoạn 1 sẽ đổi sang người dùng đăng nhập (auth()->user())
@endphp
@include('partials.icons')

<a class="skip" href="#main">Bỏ qua menu, đến nội dung chính</a>
<div class="app">
<nav class="side" aria-label="Menu chính">
  <div class="brand"><span class="logo" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span><div><b>THPT ABC</b><small>Cổng học tập</small></div></div>
  <ul>
    @foreach ($menu as [$label, $icon, $route])
      <li><a href="{{ $route ? route($route, $student) : '#' }}" @if ($route && request()->routeIs($route)) aria-current="page" @endif><svg class="i" aria-hidden="true"><use href="#{{ $icon }}"/></svg><span class="lbl">{{ $label }}</span></a></li>
    @endforeach
    {{-- Đăng xuất: giai đoạn 1 đổi thành form POST --}}
    <li class="out"><a href="#"><svg class="i" aria-hidden="true"><use href="#out"/></svg><span class="lbl">Đăng xuất</span></a></li>
  </ul>
</nav>

<div class="col">
<header class="tb">
  <span class="tb-brand"><span class="logo" aria-hidden="true" style="width:34px;height:34px;border-radius:10px"><svg class="i" style="width:18px;height:18px"><use href="#cap"/></svg></span>THPT ABC</span>
  <button class="bell" type="button" aria-label="Thông báo, {{ $d['notifications'] }} chưa đọc"><svg class="i" aria-hidden="true"><use href="#bell"/></svg><span class="n" aria-hidden="true">{{ $d['notifications'] }}</span></button>
  <a class="me" href="#" aria-label="Hồ sơ: {{ $me['name'] }}, {{ $me['code'] }}, lớp {{ $me['class'] }}"><span class="av" aria-hidden="true">{{ $me['initials'] }}</span><div><b>{{ $me['name'] }}</b><small>{{ $me['code'] }} · {{ $me['class'] }}</small></div></a>
</header>

<main id="main">
  @yield('content')
</main>
</div>
</div>

@stack('scripts')
</body>
</html>
