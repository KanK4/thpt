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

      @include('partials.password-field', [
        'id' => 'current_password',
        'label' => 'Mật khẩu hiện tại',
        'autocomplete' => 'current-password',
        'autofocus' => true,
        'invalid' => $errors->has('current_password'),
        'describedby' => $errors->has('current_password') ? 'password-error' : null,
      ])

      @include('partials.password-field', [
        'id' => 'password',
        'label' => 'Mật khẩu mới',
        'autocomplete' => 'new-password',
        'minlength' => config('security.min_password_length'),
        'invalid' => $errors->has('password'),
        'describedby' => $errors->has('password') ? 'password-error' : null,
      ])

      @include('partials.password-field', [
        'id' => 'password_confirmation',
        'label' => 'Nhập lại mật khẩu mới',
        'autocomplete' => 'new-password',
      ])

      <button class="btn-primary" type="submit">Đổi mật khẩu</button>
    </form>

    <p class="note">Mật khẩu mới dài tối thiểu {{ config('security.min_password_length') }} ký tự và phải khác mật khẩu hiện tại.</p>

    <div class="auth-actions">
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn-outline" type="submit">Đăng xuất</button>
      </form>
    </div>
  </div>
</main>
@endsection
