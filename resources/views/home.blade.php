@extends('layouts.guest')

@section('title', 'Trang chủ')

@section('content')
<main id="main" class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="logo" aria-hidden="true">@if (! empty($logoTruong))<img src="{{ $logoTruong }}" alt="" class="school-logo">@else <svg class="i"><use href="#cap"/></svg> @endif</span>{{ $tenTruong ?? 'THPT ABC' }} · Cổng học tập</div>
    <h1>Xin chào, {{ $user->full_name }}</h1>
    <p class="muted">Vai trò: {{ $user->role->label() }}. Tài khoản chưa được gắn hồ sơ, vui lòng liên hệ nhà trường.</p>

    <div class="auth-actions">
      @if ($user->hasRole(\App\Enums\Role::Teacher))
        <a class="btn-primary btn-link" href="{{ route('teacher.scores.index') }}">Nhập điểm</a>
      @endif

      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn-primary" type="submit">Đăng xuất</button>
      </form>
    </div>
  </div>
</main>
@endsection
