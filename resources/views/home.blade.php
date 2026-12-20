@extends('layouts.guest')

@section('title', 'Trang chủ')

@section('content')
<main id="main" class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="logo" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>THPT ABC · Cổng học tập</div>
    <h1>Xin chào, {{ $user->full_name }}</h1>
    <p class="muted">Vai trò: {{ $user->role->label() }}. Giao diện riêng cho vai trò này đang được xây dựng.</p>

    <div class="auth-actions">
      @if ($student)
        <a class="btn-primary btn-link" href="{{ route('student.dashboard', $student) }}">Xem trang Tổng quan (dữ liệu mẫu)</a>
      @endif

      @if ($user->hasRole(\App\Enums\Role::Teacher))
        <a class="btn-primary btn-link" href="{{ route('teacher.scores.index') }}">Nhập điểm</a>
      @endif

      @if ($user->hasRole(\App\Enums\Role::Admin))
        <a class="btn-primary btn-link" href="{{ route('admin.dashboard') }}">Tổng quan quản trị</a>
        <a class="btn-primary btn-link" href="{{ route('admin.semesters.index') }}">Khóa điểm học kỳ</a>
      @endif

      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn-primary" type="submit">Đăng xuất</button>
      </form>
    </div>
  </div>
</main>
@endsection
