@extends('layouts.admin')
@section('title', 'Lên lớp')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-promotion.css') }}">
<script src="{{ asset('js/admin-promotion.js') }}" defer></script>
@endpush

@section('content')
@php
  $grad = $from?->grade_level == 12;
  $ready = $from && $students->isNotEmpty() && ($grad || $targets->isNotEmpty());
  $old = old('from') == $from?->id ? old('students') : null;
@endphp
<div class="prm">
  <section class="adm-card prm-route">
    <form method="GET" class="prm-from">
      <label for="tu">Lớp hiện tại</label>
      <select class="form-select" id="tu" name="tu">
        <option value="">Chọn lớp</option>
        @foreach ($classes->groupBy(fn ($c) => $c->academicYear->name)->sortKeysDesc() as $year => $group)
          <optgroup label="Năm học {{ $year }}">
            @foreach ($group as $c) <option value="{{ $c->id }}" @selected($from?->id === $c->id)>{{ $c->name }} ({{ $year }})</option> @endforeach
          </optgroup>
        @endforeach
      </select>
      <noscript><button class="ds-btn ds-btn--outline">Xem lớp</button></noscript>
    </form>
    <span class="prm-arrow" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </span>
    <div class="prm-to">
      <label for="to">Chuyển đến</label>
      <select class="form-select" id="to" name="to" form="prm-form" required @disabled(! $ready)>
        <option value="">{{ $from ? 'Chọn lớp đích' : 'Chọn lớp hiện tại trước' }}</option>
        @foreach ($targets as $c) <option value="{{ $c->id }}" data-name="lớp {{ $c->name }}" @selected(old('to') == $c->id)>{{ $c->name }} ({{ $c->academicYear->name }})</option> @endforeach
        @if ($grad) <option value="tot-nghiep" data-name="tốt nghiệp" @selected(old('to') === 'tot-nghiep')>Tốt nghiệp</option> @endif
      </select>
    </div>
  </section>

  @if ($from && ! $grad && $targets->isEmpty())
    <div class="prm-warn" role="note">
      <p><strong>Chưa có lớp khối {{ $from->grade_level + 1 }} ở năm học sau.</strong> Hãy tạo năm học mới, rồi tạo lớp.</p>
      <a class="ds-btn ds-btn--outline" href="{{ route('admin.years.index') }}">Năm học</a>
      <a class="ds-btn ds-btn--outline" href="{{ route('admin.classes.index') }}">Lớp và phân công</a>
    </div>
  @endif

  @if (! $from)
    <p class="prm-empty">Chọn lớp hiện tại để xem danh sách học sinh.</p>
  @elseif ($students->isEmpty())
    <p class="prm-empty">Lớp {{ $from->name }} không có học sinh đang học.</p>
  @else
    <form method="POST" action="{{ route('admin.promotion.store') }}" id="prm-form" class="adm-card prm-list"
      data-confirm="Chuyển các học sinh đã chọn sang lớp đích?" data-confirm-title="Xác nhận lên lớp" data-confirm-ok="Chuyển lớp">
      @csrf <input type="hidden" name="from" value="{{ $from->id }}">
      <div class="prm-toolbar">
        <h2>Học sinh lớp {{ $from->name }}</h2>
        <input class="form-control" type="search" id="prm-search" placeholder="Tìm tên hoặc mã" aria-label="Tìm học sinh" hidden>
        <div class="prm-bulk" hidden>
          <button type="button" class="ds-btn ds-btn--soft" data-all="1">Chọn tất cả</button>
          <button type="button" class="ds-btn ds-btn--soft" data-all="0">Bỏ chọn tất cả</button>
          <button type="button" class="ds-btn ds-btn--soft" data-stay aria-pressed="false">Chỉ xem em ở lại</button>
        </div>
        <p>Bỏ chọn những em ở lại lớp.</p>
      </div>
      <ul class="prm-students">
        @foreach ($students as $s)
          <li>
            <label>
              <input type="checkbox" name="students[]" value="{{ $s->id }}" @checked($old === null || in_array($s->id, $old))>
              <span class="prm-name">{{ $s->full_name }}<small>{{ $s->student_code }}</small></span>
              <span class="prm-state" aria-hidden="true"></span>
            </label>
          </li>
        @endforeach
      </ul>
      <p class="prm-none" hidden>Không có học sinh phù hợp.</p>
      <div class="prm-bar">
        <p aria-live="polite"><strong data-up>{{ $students->count() }}</strong> <span data-verb>{{ $grad ? 'tốt nghiệp' : 'lên lớp' }}</span>, <strong data-keep>0</strong> ở lại</p>
        <button class="ds-btn ds-btn--primary" @disabled(! $ready)>Xác nhận</button>
      </div>
    </form>
  @endif
</div>
@endsection
