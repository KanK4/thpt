@extends('layouts.guest')

@section('title', 'Trang chủ')

@section('content')
<main id="main" class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="logo" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>THPT ABC · Cổng học tập</div>
    <h1>Xin chào, {{ $user->full_name }}</h1>
    <p class="muted">Vai trò: {{ $user->role->label() }}. Giao diện riêng cho vai trò này đang được xây dựng.</p>

    <div class="auth-actions">
      @if ($user->hasRole(\App\Enums\Role::Student, \App\Enums\Role::Guardian))
        <a class="btn-primary btn-link" href="{{ route('demo.dashboard') }}">Xem trang Tổng quan (dữ liệu mẫu)</a>
      @endif

      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn-outline" type="submit">Đăng xuất</button>
      </form>
    </div>
  </div>
</main>
@endsection
