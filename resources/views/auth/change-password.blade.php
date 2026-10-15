@extends('layouts.guest')

@section('title', 'Đổi mật khẩu')

@section('content')
<main id="main" class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="logo" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>THPT ABC · Cổng học tập</div>
    <h1>Đổi mật khẩu</h1>
    @if (auth()->user()->must_change_password)
      <p class="muted">Vì lý do an toàn, bạn cần đặt mật khẩu mới trước khi tiếp tục.</p>
    @else
      <p class="muted">Nhập mật khẩu hiện tại và mật khẩu mới.</p>
    @endif

    <form method="POST" action="{{ route('password.update') }}" novalidate>
      @csrf
      @method('PUT')
      @if ($errors->any())
        <div class="form-error" role="alert" id="password-error">
          <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
          <ul>
            @foreach ($errors->all() as $message)
              <li>{{ $message }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <label for="current_password">Mật khẩu hiện tại</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required autofocus @error('current_password') aria-invalid="true" aria-describedby="password-error" @enderror>

      <label for="password">Mật khẩu mới</label>
      <input id="password" name="password" type="password" autocomplete="new-password" minlength="{{ config('security.min_password_length') }}" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>

      <label for="password_confirmation">Nhập lại mật khẩu mới</label>
      <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

      <button class="btn-primary" type="submit">Đổi mật khẩu</button>
    </form>

    <p class="note">Mật khẩu mới dài tối thiểu {{ config('security.min_password_length') }} ký tự và phải khác mật khẩu hiện tại.</p>

    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="link-button" type="submit">Đăng xuất</button>
    </form>
  </div>
</main>
@endsection
