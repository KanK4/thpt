@extends('layouts.admin')

@section('title', 'Tổng quan')

@section('content')
@php
    $hour = (int) now()->format('G');
    $greet = $hour < 11 ? 'Chào buổi sáng' : ($hour < 14 ? 'Chào buổi trưa' : ($hour < 18 ? 'Chào buổi chiều' : 'Chào buổi tối'));
    $todos = [];
    if ($d['missingParents'] > 0) {
        $todos[] = ['a-users', $d['missingParents'].' học sinh chưa có tài khoản phụ huynh', 'Tạo tài khoản còn thiếu', route('admin.parents.index', ['loc' => 'thieu']), 'Xử lý'];
    }
    if ($d['pausedAccounts'] > 0) {
        $todos[] = ['a-lock', $d['pausedAccounts'].' tài khoản đang bị tạm khóa', 'Kiểm tra xem có cần mở lại không', route('admin.teachers.index'), 'Xem'];
    }
    if ($d['draftScores'] > 0) {
        $todos[] = ['a-draft', number_format($d['draftScores'], 0, ',', '.').' điểm nhập chưa công bố', 'Giáo viên chưa công bố; khóa học kỳ sẽ không tự công bố', route('admin.semesters.index'), 'Xem học kỳ'];
    }
@endphp

<div class="adm-dash">
<div class="adm-hello">
  <div>
    <h1>{{ $greet }}, {{ auth()->user()->full_name }}</h1>
    <p>Tình hình trường hôm nay, {{ now()->translatedFormat('d/m/Y') }}@if ($d['yearName']) · Năm học {{ $d['yearName'] }}@endif</p>
  </div>
</div>

<div class="adm-stats">
  <a class="adm-stat adm-reveal" href="{{ route('admin.students.import.create') }}">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $d['students'] }}">{{ $d['students'] }}</span><span class="adm-stat-lbl">Học sinh</span></span>
  </a>
  <a class="adm-stat adm-reveal" href="{{ route('admin.teachers.index') }}">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $d['teachers'] }}">{{ $d['teachers'] }}</span><span class="adm-stat-lbl">Giáo viên</span></span>
  </a>
  <a class="adm-stat adm-stat--ok adm-reveal" href="{{ route('admin.parents.index') }}">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-check"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $d['parents'] }}">{{ $d['parents'] }}</span><span class="adm-stat-lbl">Có phụ huynh</span></span>
  </a>
  <div class="adm-stat adm-stat--warn adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-grid"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $d['classes'] }}">{{ $d['classes'] }}</span><span class="adm-stat-lbl">Lớp năm học này</span></span>
  </div>
</div>

<div class="adm-grid adm-grid--2 adm-dash-body">
<div class="adm-dash-col">
  <section class="adm-card adm-reveal" aria-labelledby="todo-h">
    <div class="adm-card-head"><h2 id="todo-h">Việc cần chú ý</h2></div>
    @if ($todos === [])
      <ul class="adm-todo"><li><span class="adm-todo-ico is-ok"><svg class="i" aria-hidden="true"><use href="#a-check"/></svg></span><div class="adm-todo-main"><b>Mọi thứ đều ổn</b><span>Không có việc nào đang chờ xử lý.</span></div></li></ul>
    @else
      <ul class="adm-todo">
        @foreach ($todos as [$ico, $title, $hint, $url, $cta])
          <li>
            <span class="adm-todo-ico"><svg class="i" aria-hidden="true"><use href="#{{ $ico }}"/></svg></span>
            <div class="adm-todo-main"><b>{{ $title }}</b><span>{{ $hint }}</span></div>
            <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ $url }}">{{ $cta }}</a>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="adm-card adm-reveal" aria-labelledby="quick-h">
    <div class="adm-card-head"><h2 id="quick-h">Lối tắt</h2></div>
    <div class="adm-quick">
      <a href="{{ route('admin.students.import.create') }}"><svg class="i" aria-hidden="true"><use href="#a-upload"/></svg>Nhập học sinh</a>
      <a href="{{ route('admin.teachers.index') }}#them"><svg class="i" aria-hidden="true"><use href="#a-plus"/></svg>Thêm giáo viên</a>
      <a href="{{ route('admin.parents.index') }}"><svg class="i" aria-hidden="true"><use href="#a-users"/></svg>Phụ huynh</a>
      <a href="{{ route('admin.semesters.index') }}"><svg class="i" aria-hidden="true"><use href="#a-lock"/></svg>Khóa điểm</a>
      <a href="{{ route('admin.ai.index') }}"><svg class="i" aria-hidden="true"><use href="#ai"/></svg>Trợ lý AI</a>
      @if (\Illuminate\Support\Facades\Route::has('admin.announcements.create'))
        <a href="{{ route('admin.announcements.create') }}"><svg class="i" aria-hidden="true"><use href="#a-bell"/></svg>Gửi thông báo</a>
      @endif
    </div>
  </section>
</div>
<div class="adm-dash-col">
  <section class="adm-card adm-reveal" aria-labelledby="sys-h">
    <div class="adm-card-head"><h2 id="sys-h">Hệ thống</h2></div>
    <ul class="adm-todo">
      <li>
        <span class="adm-todo-ico {{ $d['aiEnabled'] ? 'is-ok' : '' }}"><svg class="i" aria-hidden="true"><use href="#ai"/></svg></span>
        <div class="adm-todo-main"><b>Trợ lý AI</b><span>{{ $d['aiEnabled'] ? 'Học sinh đang dùng được.' : 'Đang tắt, học sinh chỉ thấy thông báo tắt.' }}</span></div>
        <span class="ds-badge {{ $d['aiEnabled'] ? 'ds-badge--ok' : 'ds-badge--warn' }}">{{ $d['aiEnabled'] ? 'Đang bật' : 'Đang tắt' }}</span>
      </li>
      <li>
        <span class="adm-todo-ico {{ $d['semesterOpen'] === 0 && $d['semesterTotal'] > 0 ? 'is-ok' : '' }}"><svg class="i" aria-hidden="true"><use href="#a-sem"/></svg></span>
        <div class="adm-todo-main"><b>Học kỳ</b><span>{{ $d['semesterOpen'] }} đang mở nhập điểm, {{ $d['semesterTotal'] - $d['semesterOpen'] }} đã khóa.</span></div>
        <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('admin.semesters.index') }}">Quản lý</a>
      </li>
    </ul>
  </section>

  <section class="adm-card adm-card--feed adm-reveal" aria-labelledby="feed-h">
    <div class="adm-card-head"><h2 id="feed-h">Hoạt động gần đây</h2></div>
    @if ($d['recent'] === [])
      <p class="adm-empty">Chưa có hoạt động nào được ghi lại.</p>
    @else
      <ol class="adm-feed">
        @foreach ($d['recent'] as $row)
          <li><b>{{ $row['label'] }}</b><small>{{ $row['who'] }} · {{ $row['at']?->format('H:i d/m/Y') }}</small></li>
        @endforeach
      </ol>
    @endif
  </section>
</div>
</div>
</div>
@endsection
