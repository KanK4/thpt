@extends('layouts.guest')

@section('title', 'Đăng nhập')

@section('content')
{{-- Trang đăng nhập: CSS và JS riêng (login.css, login.js) --}}
<link rel="stylesheet" href="{{ asset('css/login.css') }}">

<main id="main" class="lg" data-role="hs">
  <div class="lg-card">
    <section class="lg-side" aria-label="Giới thiệu">
      <div class="lg-brand"><span class="lg-logo" aria-hidden="true">@if (! empty($logoTruong))<img src="{{ $logoTruong }}" alt="" class="school-logo">@else <svg class="i"><use href="#cap"/></svg> @endif</span>{{ $tenTruong ?? 'THPT ABC' }} · Cổng học tập</div>
      <div class="lg-intro" aria-live="polite">
        <p class="lg-title" data-title>Chào em, hôm nay học gì?</p>
        <p class="lg-desc" data-desc>Xem điểm, theo dõi tiến bộ và đặt mục tiêu cho học kỳ của bạn.</p>
      </div>
      <div class="lg-art" aria-hidden="true">
        <div class="lg-scene lg-hs"><div class="m-card"><b>Tiến bộ của em</b><div class="m-bars"><i style="--v:38%"></i><i style="--v:52%"></i><i style="--v:46%"></i><i style="--v:68%"></i><i style="--v:62%"></i><i style="--v:84%"></i><i style="--v:96%"></i></div></div><div class="m-card m-row"><em><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/></svg></em><p><b>Mục tiêu học kỳ</b><small>Đang đi đúng hướng</small></p><u>Tốt</u></div></div>
        <div class="lg-scene lg-ph"><div class="m-card m-row"><em><svg viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></svg></em><p><b>Con đã đến lớp</b><small>Điểm danh tiết 1</small></p><u>Có mặt</u></div><div class="m-card m-row"><em><svg viewBox="0 0 24 24"><path d="M12 3l3 6 6 1-4 4 1 6-6-3-6 3 1-6-4-4 6-1z"/></svg></em><p><b>Điểm mới</b><small>Môn Toán vừa được cập nhật</small></p><u>Xem</u></div><div class="m-card m-row"><em><svg viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/></svg></em><p><b>Tin từ giáo viên</b><small>Họp phụ huynh cuối kỳ</small></p><u>Mới</u></div></div>
        <div class="lg-scene lg-gv"><div class="m-card"><b>Điểm danh hôm nay</b><div class="m-seats"><i></i><i></i><i></i><i></i><i></i><i class="off"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i class="off"></i><i></i><i></i><i></i><i></i><i></i><i></i></div></div><div class="m-card m-row"><em><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg></em><p><b>Tiết tiếp theo</b><small>Xem lịch dạy trong tuần</small></p><u>Lịch</u></div></div>
        <div class="lg-scene lg-qt"><div class="m-card"><b>Toàn trường</b><div class="m-bars"><i style="--v:80%"></i><i style="--v:65%"></i><i style="--v:92%"></i><i style="--v:74%"></i><i style="--v:58%"></i><i style="--v:86%"></i><i style="--v:70%"></i></div></div><div class="m-card m-row"><em><svg viewBox="0 0 24 24"><path d="M4 6h16v14H4zM4 10h16M8 3v5M16 3v5"/></svg></em><p><b>Thời khóa biểu</b><small>Đã xếp cho các lớp</small></p><u>Xong</u></div><div class="m-card m-row"><em><svg viewBox="0 0 24 24"><path d="M8 7h11M8 12h11M8 17h11M4 7h1M4 12h1M4 17h1"/></svg></em><p><b>Nhật ký hệ thống</b><small>Theo dõi mọi thay đổi</small></p><u>Xem</u></div></div>
      </div>
    </section>

    <section class="lg-main">
      <h1>Đăng nhập</h1>
      <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <fieldset class="lg-tabs">
          <legend class="sr">Bạn là</legend>
          @php($icons = ['hs' => '<path d="M2 9l10-5 10 5-10 5zM6 11v5c3 3 9 3 12 0v-5"/>', 'ph' => '<circle cx="9" cy="8" r="3.5"/><circle cx="17" cy="11" r="2.5"/><path d="M3 20c0-7 12-7 12 0M15 20c0-4 6-4 6 0"/>', 'gv' => '<path d="M3 4h18v12H3zM8 20l4-4 4 4M7 9h7M7 12h4"/>', 'qt' => '<path d="M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6zM9 12l2 2 4-4"/>'])
          <span class="lg-pill" aria-hidden="true"></span>
          @foreach (['hs' => 'Học sinh', 'ph' => 'Phụ huynh', 'gv' => 'Giáo viên', 'qt' => 'Quản trị'] as $key => $label)
            <label><input type="radio" name="vai_tro" value="{{ $key }}" @checked($key === 'hs')><span><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$key] !!}</svg>{{ $label }}</span></label>
          @endforeach
        </fieldset>

        @if ($errors->any())
          <div class="form-error" role="alert" id="login-error">
            <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
            <span>{{ $errors->first() }}</span>
          </div>
        @endif

        <div class="lg-field">
          <label for="username">Tên đăng nhập</label>
          <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus
            aria-describedby="username-hint{{ $errors->any() ? ' login-error' : '' }}" @if ($errors->any()) aria-invalid="true" @endif>
          <small id="username-hint" data-hint>HS kèm mã học sinh của bạn.</small>
        </div>

        <div class="lg-field">
          @include('partials.password-field', [
            'id' => 'password',
            'label' => 'Mật khẩu',
            'autocomplete' => 'current-password',
            'describedby' => $errors->any() ? 'login-error' : null,
          ])
          <small class="lg-caps" data-caps hidden>Phím Caps Lock đang bật.</small>
        </div>

        <button class="lg-submit" type="submit">Đăng nhập</button>
      </form>
      <p class="lg-note">Quên mật khẩu? Vui lòng liên hệ giáo viên chủ nhiệm hoặc nhà trường để được đặt lại.</p>
    </section>
  </div>
</main>
<script src="{{ asset('js/login.js') }}" defer></script>
@endsection
