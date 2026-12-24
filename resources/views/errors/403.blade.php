@extends('layouts.guest')

@section('title', 'Không có quyền truy cập')

@section('content')
<main id="main" class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="logo" aria-hidden="true">@if (! empty($logoTruong))<img src="{{ $logoTruong }}" alt="" class="school-logo">@else <svg class="i"><use href="#cap"/></svg> @endif</span>{{ $tenTruong ?? 'THPT ABC' }} · Cổng học tập</div>
    <h1>Bạn không có quyền mở trang này</h1>
    <p class="muted">Tài khoản đang đăng nhập không được phép xem trang bạn vừa mở. Nếu bạn cần dùng tài khoản khác, hãy đăng xuất rồi đăng nhập lại.</p>

    <div class="auth-actions">
      @auth
        <a class="btn-primary btn-link" href="{{ route('home') }}">Về trang chủ</a>

        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button class="btn-primary" type="submit">Đăng xuất</button>
        </form>
      @else
        <a class="btn-primary btn-link" href="{{ route('login') }}">Đến trang đăng nhập</a>
      @endauth
    </div>
  </div>
</main>
@endsection
