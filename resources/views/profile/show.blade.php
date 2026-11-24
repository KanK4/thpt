@extends($layout)

@section('title', 'Cá nhân')

@section('content')
@php
    // Layout học sinh dùng student.css (không hiện thông báo và lỗi); hai layout còn lại dùng Bootstrap và tự hiện thông báo.
    $plain = $layout === 'layouts.student';
    $card = $plain ? 'card' : 'tch-card mb-3';
    $field = $plain ? '' : 'form-control';
    $label = $plain ? '' : 'form-label fw-semibold';
    $button = $plain ? '' : 'btn btn-primary';
    $rows = ['Họ tên' => $user->full_name, 'Tên đăng nhập' => $user->username, 'Vai trò' => $user->role->label()] + $details;
    $min = config('security.min_password_length');
@endphp

@if ($plain)
  <div class="head">
    <div>
      <h1>Cá nhân</h1>
      <p class="muted">Thông tin tài khoản và đổi mật khẩu</p>
    </div>
  </div>

  @if (session('status'))
    <div class="alert a-goal" role="status"><div><b>Đã xong</b><p>{{ session('status') }}</p></div></div>
  @endif

  @if ($errors->any())
    <div class="alert a-bad" role="alert">
      <div>
        <b>Chưa đổi được mật khẩu</b>
        @foreach ($errors->all() as $message)
          <p>{{ $message }}</p>
        @endforeach
      </div>
    </div>
  @endif
@else
  <h1 class="h4 fw-bold mb-3">Cá nhân</h1>
@endif

<section class="{{ $card }}" aria-labelledby="h-info">
  <h2 id="h-info" @if (! $plain) class="h5 fw-bold" @endif>Thông tin tài khoản</h2>
  @foreach ($rows as $name => $value)
    <p><b>{{ $name }}:</b> {{ $value }}</p>
  @endforeach
</section>

<section id="doi-mat-khau" class="{{ $card }}" aria-labelledby="h-password">
  <h2 id="h-password" @if (! $plain) class="h5 fw-bold" @endif>Đổi mật khẩu</h2>
  <form method="POST" action="{{ route('password.update') }}">
    @csrf
    @method('PUT')
    <p>
      <label class="{{ $label }}" for="current_password">Mật khẩu hiện tại</label><br>
      <input class="{{ $field }}" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
    </p>
    <p>
      <label class="{{ $label }}" for="password">Mật khẩu mới</label><br>
      <input class="{{ $field }}" id="password" name="password" type="password" autocomplete="new-password" minlength="{{ $min }}" required>
    </p>
    <p>
      <label class="{{ $label }}" for="password_confirmation">Nhập lại mật khẩu mới</label><br>
      <input class="{{ $field }}" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
    </p>
    <button class="{{ $button }}" type="submit">Đổi mật khẩu</button>
  </form>
  <p class="note">Mật khẩu mới dài tối thiểu {{ $min }} ký tự và phải khác mật khẩu hiện tại.</p>
</section>
@endsection