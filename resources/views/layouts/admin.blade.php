<!DOCTYPE html>
<html lang="vi" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title>@yield('title', 'Quản trị') · THPT ABC</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/design.css') }}">
<link rel="stylesheet" href="{{ asset('css/teacher.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}">
<script src="{{ asset('js/ui.js') }}"></script>
<script src="{{ asset('js/admin.js') }}" defer></script>
@stack('head')
</head>
<body>
@include('partials.icons')
@include('admin.partials.icons')
<a class="skip" href="#main">Bỏ qua, đến nội dung chính</a>

<header class="adm-header">
  <div class="container-xxl adm-wrap">
    <a class="adm-brand" href="{{ route('home') }}">
      <span class="adm-brand-mark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" focusable="false">
          <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="currentColor"/>
          <path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="currentColor" opacity="0.85"/>
        </svg>
      </span>
      <span class="adm-brand-text">
        <span class="adm-brand-title">THPT ABC</span>
        <span class="adm-brand-sub">Quản trị</span>
      </span>
    </a>

    <div class="adm-tools">
      @include('partials.theme-toggle')
      @include('admin.partials.user-menu')
    </div>

    @include('admin.partials.nav')
  </div>
</header>

<main id="main" class="container-xxl py-4 adm-page">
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
</body>
</html>
