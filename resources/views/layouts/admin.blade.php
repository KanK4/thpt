<!DOCTYPE html>
<html lang="vi" class="no-js">
<head>
<meta charset="utf-8">
{{-- Gỡ no-js trước khi vẽ, nếu để shell.js gỡ sau thì menu co từ toàn màn hình lại, trang bị giật --}}
<script>document.documentElement.classList.remove('no-js')</script>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title>@yield('title', 'Quản trị') · {{ $tenTruong ?? 'THPT ABC' }}</title>
@include('partials.favicon')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/design.css') }}">
<link rel="stylesheet" href="{{ asset('css/teacher.css') }}">
<link rel="stylesheet" href="{{ asset('css/shell.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
<link rel="stylesheet" href="{{ asset('css/toast.css') }}">
<script src="{{ asset('js/ui.js') }}"></script>
<script src="{{ asset('js/shell.js') }}" defer></script>
<script src="{{ asset('js/admin.js') }}" defer></script>
<script src="{{ asset('js/toast.js') }}" defer></script>
@stack('head')
</head>
<body>
@include('partials.icons')
@include('admin.partials.icons')
<a class="skip" href="#main">Bỏ qua, đến nội dung chính</a>

<div class="adm-shell" id="adm-shell">
  <script>try{if(localStorage.getItem('adm.side.collapsed')==='1'&&innerWidth>=1100)document.getElementById('adm-shell').classList.add('is-collapsed')}catch(e){}</script>
  <div class="adm-scrim" data-nav-close hidden></div>

  <aside class="adm-side" id="adm-side" aria-label="Thanh điều hướng quản trị">
    <div class="adm-side-top">
      <a class="adm-brand" href="{{ route('admin.dashboard') }}">
        <span class="adm-brand-mark" aria-hidden="true">
          @if (! empty($logoTruong))
            <img src="{{ $logoTruong }}" alt="" class="school-logo">
          @else
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" focusable="false">
            <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="currentColor"/>
            <path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="currentColor" opacity="0.85"/>
          </svg>
          @endif
        </span>
        <span class="adm-brand-text">
          <span class="adm-brand-title">{{ $tenTruong ?? 'THPT ABC' }}</span>
          <span class="adm-brand-sub">Quản trị</span>
        </span>
      </a>
      <button type="button" class="adm-iconbtn adm-side-close" data-nav-close aria-label="Đóng menu">
        <svg class="i" aria-hidden="true"><use href="#a-close"/></svg>
      </button>
    </div>

    @include('admin.partials.nav')

    <button type="button" class="adm-collapse" id="adm-collapse" aria-pressed="false">
      <svg class="i" aria-hidden="true"><use href="#a-chev"/></svg><span>Thu gọn menu</span>
    </button>
  </aside>

  <div class="adm-main">
    <header class="adm-header">
      <button type="button" class="adm-iconbtn adm-burger" data-nav-open aria-controls="adm-side" aria-expanded="false" aria-label="Mở menu">
        <svg class="i" aria-hidden="true"><use href="#a-menu"/></svg>
      </button>
      <a class="adm-top-brand" href="{{ route('admin.dashboard') }}">{{ $tenTruong ?? 'THPT ABC' }}</a>
      <p class="adm-crumb">@yield('title', 'Quản trị')</p>
      <div class="adm-tools">
        @include('partials.theme-toggle')
        @include('admin.partials.user-menu')
      </div>
    </header>

<main id="main" class="adm-page">
  @if (session('status'))
    <div class="alert alert-success tch-alert adm-flash mb-3" role="status">
      <svg class="i" aria-hidden="true"><use href="#info"/></svg>
      <div class="fw-medium">{{ session('status') }}</div>
    </div>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger tch-alert adm-flash mb-3" role="alert">
      <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
      <div>
        <p class="fw-semibold mb-1">Chưa thực hiện được:</p>
        <ul class="mb-0 ps-4">
          @foreach ($errors->all() as $message)
            <li>{{ $message }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  @endif

  @yield('content')
</main>
  </div>
</div>
<link rel="stylesheet" href="{{ asset('css/vi-date.css') }}">
<script src="{{ asset('js/vi-date.js') }}" defer></script>
</body>
</html>
