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
        <p class="lg-title" data-title>Góc học sinh</p>
        <p class="lg-desc" data-desc>Xem điểm, theo dõi tiến bộ và đặt mục tiêu cho học kỳ của bạn.</p>
      </div>
      <div class="lg-scene lg-hs" data-for="hs">
        <svg class="lg-chart" viewBox="0 0 480 170" aria-hidden="true" focusable="false">
        <path class="lg-area" d="M8 150 88 122 168 134 248 88 328 98 408 54 472 30V170H8Z"/>
        <path class="lg-line" pathLength="1" d="M8 150 88 122 168 134 248 88 328 98 408 54 472 30"/>
        <circle class="lg-dot" cx="472" cy="30" r="7"/>
      </svg>
      </div>
      <ul class="lg-scene lg-ph" data-for="ph">
        <li><b>Chuyên cần</b><span>Biết con đi học, nghỉ hay đi muộn</span></li>
        <li><b>Điểm số</b><span>Xem kết quả của con theo từng môn</span></li>
        <li><b>Liên lạc</b><span>Nhận thông báo và nhắn với giáo viên</span></li>
      </ul>
      <ul class="lg-scene lg-gv" data-for="gv">
        <li><b>Sổ điểm</b><span>Nhập và sửa điểm</span></li>
        <li><b>Điểm danh</b><span>Ghi nhanh từng tiết</span></li>
        <li><b>Lịch dạy</b><span>Xem theo tuần</span></li>
        <li><b>Bài tập</b><span>Giao và theo dõi</span></li>
      </ul>
      <ul class="lg-scene lg-qt" data-for="qt">
        <li><b>Lớp học</b><span>Sắp xếp lớp, lên lớp</span></li>
        <li><b>Tài khoản</b><span>Học sinh, giáo viên, phụ huynh</span></li>
        <li><b>Thời khóa biểu</b><span>Xếp và đổi lịch</span></li>
        <li><b>Nhật ký</b><span>Theo dõi thay đổi</span></li>
      </ul>
    </section>

    <section class="lg-main">
      <h1>Đăng nhập</h1>
      <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <fieldset class="lg-tabs">
          <legend class="sr">Bạn là</legend>
          <span class="lg-pill" aria-hidden="true"></span>
          @foreach (['hs' => 'Học sinh', 'ph' => 'Phụ huynh', 'gv' => 'Giáo viên', 'qt' => 'Quản trị'] as $key => $label)
            <label><input type="radio" name="vai_tro" value="{{ $key }}" @checked($key === 'hs')><span>{{ $label }}</span></label>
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
