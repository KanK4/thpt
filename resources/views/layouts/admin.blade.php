<!DOCTYPE html>
<html lang="vi">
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
<script src="{{ asset('js/ui.js') }}"></script>
</head>
<body>
@include('partials.icons')
<a class="skip" href="#main">Bỏ qua, đến nội dung chính</a>

<header class="tch-header">
  <div class="container-xxl d-flex flex-wrap align-items-center justify-content-between gap-3 py-2">
    <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4">
      <a class="tch-brand" href="{{ route('home') }}">
        <span class="tch-brand-mark" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" focusable="false">
            <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="currentColor"/>
            <path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="currentColor" opacity="0.85"/>
          </svg>
        </span>
        <span class="tch-brand-text">
          <span class="tch-brand-title">THPT ABC</span>
          <span class="tch-brand-sub">Quản trị</span>
        </span>
      </a>

      <nav class="d-flex flex-wrap align-items-center gap-2" aria-label="Menu quản trị">
        <a class="tch-link" href="{{ route('admin.semesters.index') }}" @if (request()->routeIs('admin.semesters.*')) aria-current="page" @endif>Khóa điểm học kỳ</a>
        <a class="tch-link" href="{{ route('admin.ai.index') }}" @if (request()->routeIs('admin.ai.*')) aria-current="page" @endif>Trợ lý AI</a>
        <a class="tch-link" href="{{ route('admin.students.import.create') }}" @if (request()->routeIs('admin.students.import.*')) aria-current="page" @endif>Nhập học sinh</a>
      </nav>
    </div>

    <div class="d-flex align-items-center gap-2">
      @include('partials.theme-toggle')
      <details class="tch-user-menu">
        <summary class="tch-user-chip">
          @include('partials.avatar', ['user' => auth()->user(), 'initials' => auth()->user()->initials(), 'class' => 'tch-user-avatar', 'px' => 28])
          <span class="tch-user-name">{{ auth()->user()->full_name }}</span>
          <span class="tch-user-role">{{ auth()->user()->role->label() }}</span>
        </summary>
        <ul class="tch-user-list">
          <li><a href="{{ route('profile.show') }}">Cá nhân</a></li>
          <li><a href="{{ route('notifications.index') }}">Thông báo</a></li>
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
  </div>
</header>

<main id="main" class="container-xxl py-4">
  @if (session('status'))
    <div class="alert alert-success tch-alert d-flex align-items-center gap-2 mb-3" role="status">
      <svg class="i" aria-hidden="true"><use href="#info"/></svg>
      <div class="fw-medium">{{ session('status') }}</div>
    </div>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger tch-alert mb-3" role="alert">
      <p class="fw-semibold mb-1 d-flex align-items-center gap-2">
        <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
        <span>Chưa thực hiện được:</span>
      </p>
      <ul class="mb-0 ps-4">
        @foreach ($errors->all() as $message)
          <li>{{ $message }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @yield('content')
</main>
</body>
</html>