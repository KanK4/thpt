<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Giáo viên') · {{ $tenTruong ?? 'THPT ABC' }}</title>
@include('partials.favicon')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/design.css') }}">
<link rel="stylesheet" href="{{ asset('css/teacher.css') }}">
<link rel="stylesheet" href="{{ asset('css/teacher-ui.css') }}">
<link rel="stylesheet" href="{{ asset('css/toast.css') }}">
<script src="{{ asset('js/ui.js') }}"></script>
</head>
<body>
<a class="skip" href="#main">Bỏ qua, đến nội dung chính</a>

<header class="tch-header">
  <div class="container-xxl d-flex flex-wrap align-items-center justify-content-between gap-3 py-2">
    <div class="d-flex align-items-center gap-3 gap-md-4">
      <a class="tch-brand" href="{{ route('home') }}">
        <span class="tch-brand-mark" aria-hidden="true">
          @if (! empty($logoTruong))
            <img src="{{ $logoTruong }}" alt="" class="school-logo">
          @else
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" focusable="false">
            <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="currentColor"/>
            <path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="currentColor" opacity="0.85"/>
          </svg>
          @endif
        </span>
        <span class="tch-brand-text">
          <span class="tch-brand-title">{{ $tenTruong ?? 'THPT ABC' }}</span>
          <span class="tch-brand-sub">Cổng giáo viên</span>
        </span>
      </a>

      <nav class="d-flex align-items-center gap-2" aria-label="Menu giáo viên">
        <a class="tch-link" href="{{ route('teacher.scores.index') }}" @if (request()->routeIs('teacher.scores.*')) aria-current="page" @endif>
          <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
            <path fill="currentColor" d="M2 2.5A1.5 1.5 0 0 1 3.5 1h9A1.5 1.5 0 0 1 14 2.5v11a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 2 13.5v-11zm3 2a.5.5 0 0 0 0 1h6a.5.5 0 0 0 0-1H5zm0 3a.5.5 0 0 0 0 1h6a.5.5 0 0 0 0-1H5zm0 3a.5.5 0 0 0 0 1h4a.5.5 0 0 0 0-1H5z"/>
          </svg>
          <span>Nhập điểm</span>
        </a>
        <a class="tch-link" href="{{ route('teacher.schedule.index') }}" @if (request()->routeIs('teacher.schedule.*')) aria-current="page" @endif>
          <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
            <path fill="currentColor" d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
            <path fill="currentColor" d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
          </svg>
          <span>Lịch dạy</span>
        </a>
        <a class="tch-link" href="{{ route('teacher.homework.index') }}" @if (request()->routeIs('teacher.homework.*')) aria-current="page" @endif>
          <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
            <path fill="currentColor" d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/>
          </svg>
          <span>Báo lịch</span>
        </a>
        @php $homeroomClass = app(\App\Services\Homeroom\HomeroomClassService::class)->classesFor(auth()->user())->first(); @endphp
        @if ($homeroomClass)
          <a class="tch-link" href="{{ route('teacher.homeroom.index') }}" @if (request()->routeIs('teacher.homeroom.*')) aria-current="page" @endif>
            <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
              <path fill="currentColor" d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1H7zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>
              <path fill="currentColor" d="M4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z"/>
            </svg>
            <span>Lớp chủ nhiệm</span>
            @php $waiting = \App\Models\LeaveRequest::query()->where('class_id', $homeroomClass->id)->where('status', \App\Enums\LeaveStatus::Pending->value)->count(); @endphp
            @if ($waiting > 0)<span class="badge rounded-pill text-bg-warning" title="Đơn xin nghỉ chờ duyệt">{{ $waiting }}<span class="visually-hidden"> đơn chờ duyệt</span></span>@endif
          </a>
        @endif
      </nav>
    </div>

    <div class="d-flex align-items-center gap-2">
      @php $bellCount = app(\App\Services\Announcements\AnnouncementService::class)->unreadCount(auth()->user()); @endphp
      <a class="tch-bell" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif aria-label="Thông báo, {{ $bellCount }} chưa đọc">
        <svg width="18" height="18" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
          <path fill="currentColor" d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2zm.995-14.901a1 1 0 1 0-1.99 0A5.002 5.002 0 0 0 3 6c0 1.098-.5 6-2 7h14c-1.5-1-2-5.902-2-7 0-2.42-1.72-4.44-4.005-4.901z"/>
        </svg>
        @if ($bellCount > 0)
          <span class="tch-bell-count" aria-hidden="true">{{ $bellCount > 99 ? '99+' : $bellCount }}</span>
        @endif
      </a>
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
      <svg class="flex-shrink-0" width="18" height="18" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
        <path fill="currentColor" d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
      </svg>
      <div class="fw-medium">{{ session('status') }}</div>
    </div>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger tch-alert mb-3" role="alert">
      <p class="fw-semibold mb-1 d-flex align-items-center gap-2">
        <svg class="flex-shrink-0" width="18" height="18" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
          <path fill="currentColor" d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
        </svg>
        <span>Chưa lưu được:</span>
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
<script>
  (function () {
    var header = document.querySelector('.tch-header');
    if (!header) { return; }
    var root = document.documentElement;
    var setNav = function () {
      root.style.setProperty('--tch-nav-h', header.getBoundingClientRect().height + 'px');
    };
    setNav();
    window.addEventListener('resize', setNav);
    window.addEventListener('orientationchange', setNav);
    window.addEventListener('load', setNav);
    if (window.ResizeObserver) { new ResizeObserver(setNav).observe(header); }
  })();
</script>
@stack('scripts')
<script src="{{ asset('js/toast.js') }}" defer></script>
<script src="{{ asset('js/teacher-ui.js') }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/vi-date.css') }}">
<script src="{{ asset('js/vi-date.js') }}" defer></script>
</body>
</html>
