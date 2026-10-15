@extends('layouts.guest')

@section('title', 'Đăng nhập')

@section('content')
<main id="main" class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="logo" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>THPT ABC · Cổng học tập</div>
    <h1>Đăng nhập</h1>
    <p class="muted">Dùng tên đăng nhập do nhà trường cấp.</p>

    <form method="POST" action="{{ route('login') }}" novalidate>
      @csrf
      @if ($errors->any())
        <div class="form-error" role="alert" id="login-error">
          <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
          <span>{{ $errors->first() }}</span>
        </div>
      @endif

      <label for="username">Tên đăng nhập</label>
      <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus @if ($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif>

      @include('partials.password-field', [
        'id' => 'password',
        'label' => 'Mật khẩu',
        'autocomplete' => 'current-password',
        'describedby' => $errors->any() ? 'login-error' : null,
      ])

      <button class="btn-primary" type="submit">Đăng nhập</button>
    </form>

    <p class="note">Quên mật khẩu? Vui lòng liên hệ giáo viên chủ nhiệm hoặc nhà trường để được đặt lại.</p>
  </div>
</main>
@endsection
