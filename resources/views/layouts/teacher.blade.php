<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'Giáo viên') · THPT ABC</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/teacher.css') }}">
</head>
<body>
<a class="skip" href="#main">Bỏ qua, đến nội dung chính</a>

<header class="tch-header">
  <div class="container-xxl d-flex flex-wrap align-items-center justify-content-between gap-3 py-2">
    <div class="d-flex align-items-center gap-4">
      <a class="tch-brand" href="{{ route('home') }}">
        <span class="tch-brand-mark" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 16 16" fill="none" focusable="false">
            <path d="M8 1.5L1 5l7 3.5L15 5 8 1.5z" fill="currentColor"/>
            <path d="M3.5 7.25v3.5C3.5 12.25 5.5 13.5 8 13.5s4.5-1.25 4.5-2.75v-3.5L8 9.5 3.5 7.25z" fill="currentColor" opacity="0.85"/>
          </svg>
        </span>
        <span>THPT ABC <span class="tch-brand-sub">· Cổng học tập</span></span>
      </a>

      <nav class="d-flex align-items-center gap-2" aria-label="Menu giáo viên">
        <a class="tch-link" href="{{ route('teacher.scores.index') }}" @if (request()->routeIs('teacher.scores.*')) aria-current="page" @endif>
          <svg width="15" height="15" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
            <path fill="currentColor" d="M2 2.5A1.5 1.5 0 0 1 3.5 1h9A1.5 1.5 0 0 1 14 2.5v11a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 2 13.5v-11zm3 2a.5.5 0 0 0 0 1h6a.5.5 0 0 0 0-1H5zm0 3a.5.5 0 0 0 0 1h6a.5.5 0 0 0 0-1H5zm0 3a.5.5 0 0 0 0 1h4a.5.5 0 0 0 0-1H5z"/>
          </svg>
          Nhập điểm
        </a>
      </nav>
    </div>

    <div class="d-flex align-items-center gap-2">
      <div class="tch-user-chip">
        <span class="tch-user-name">{{ auth()->user()->full_name }}</span>
        <span class="tch-user-role">{{ auth()->user()->role->label() }}</span>
      </div>
      <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button class="btn btn-sm btn-outline-primary tch-logout-btn" type="submit">Đăng xuất</button>
      </form>
    </div>
  </div>
</header>

<main id="main" class="container-xxl py-4">
  @if (session('status'))
    <div class="alert alert-success tch-alert d-flex align-items-center gap-2" role="status">
      <svg class="flex-shrink-0" width="18" height="18" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
        <path fill="currentColor" d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
      </svg>
      <div>{{ session('status') }}</div>
    </div>
  @endif

  @if ($errors->any())
    <div class="alert alert-danger tch-alert" role="alert">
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
</body>
</html>