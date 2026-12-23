@extends('layouts.admin')

@section('title', 'Năm học và học kỳ')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-years.css') }}">
<script src="{{ asset('js/admin-years.js') }}" defer></script>
@endpush

@section('content')
<div class="yr">
<div class="ds-banner adm-banner yr-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-sem"/></svg></span>
    <div>
      <h1>Năm học và học kỳ</h1>
      <p>Học kỳ đang diễn ra được chọn theo ngày, trong năm học hiện tại.</p>
    </div>
  </div>
</div>

@if ($errors->any())
  <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<details class="adm-card yr-new mb-3" @if ($errors->any() || $years->isEmpty()) open @endif>
<summary>Tạo năm học mới</summary>
<form method="POST" action="{{ route('admin.years.store') }}">
  @csrf
  <div class="adm-card-body adm-tt-filter">
    <div>
      <label class="ds-label" for="name">Tên năm học</label>
      <input class="form-control" id="name" name="name" value="{{ old('name') }}" placeholder="2027-2028" pattern="\d{4}-\d{4}" required>
    </div>
    @foreach (['hk1_start' => 'Bắt đầu học kỳ 1', 'hk1_end' => 'Kết thúc học kỳ 1', 'hk2_start' => 'Bắt đầu học kỳ 2', 'hk2_end' => 'Kết thúc học kỳ 2'] as $field => $label)
      <div>
        <label class="ds-label" for="{{ $field }}">{{ $label }}</label>
        <input type="date" class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" required>
      </div>
    @endforeach
    <button class="ds-btn ds-btn--primary" type="submit">Tạo năm học</button>
  </div>
</form>
</details>

@forelse ($years as $year)
  <section class="adm-card mb-3 {{ $year->is_current ? 'yr-current' : '' }}">
    <div class="adm-card-head">
      <h2>Năm học {{ $year->name }} @if ($year->is_current)<span class="ds-badge ds-badge--ok">Hiện tại</span>@endif</h2>
      @unless ($year->is_current)
        <form method="POST" action="{{ route('admin.years.current', $year->id) }}"
              data-confirm="Đặt {{ $year->name }} làm năm học hiện tại? Năm này đang có {{ $year->classes_count }} lớp. Giáo viên và học sinh sẽ chuyển sang dữ liệu của năm này."
              data-confirm-title="Đổi năm học hiện tại" data-confirm-ok="Đổi năm" data-confirm-danger="1">
          @csrf
          <button class="ds-btn ds-btn--outline ds-btn--sm" type="submit">Đặt làm hiện tại</button>
        </form>
      @endunless
    </div>
    <div class="adm-card-body">
      @php
        $first = $year->semesters->first(); $last = $year->semesters->last();
        $today = today();
      @endphp
      <p class="adm-muted small">{{ $year->classes_count }} lớp</p>
      @if ($first)
        @php
          $from = $first->start_date; $to = $last->end_date;
          $total = max(1, $from->diffInDays($to));
          $pos = fn ($d) => round(min(100, max(0, $from->diffInDays($d, false) / $total * 100)), 2);
        @endphp
        <div class="yr-line" aria-hidden="true">
          @foreach ($year->semesters as $sm)
            <span class="yr-seg yr-seg--{{ $sm->number }}" style="left:{{ $pos($sm->start_date) }}%;width:{{ $pos($sm->end_date) - $pos($sm->start_date) }}%">HK{{ $sm->number }}</span>
          @endforeach
          @if ($today->betweenIncluded($from, $to))<i class="yr-today" style="left:{{ $pos($today) }}%"></i>@endif
        </div>
        <div class="yr-ends adm-muted small">
          <span>{{ $from->format('d/m/Y') }}</span>
          @if ($today->betweenIncluded($from, $to))<span>Hôm nay {{ $today->format('d/m') }}, đã qua {{ round($pos($today)) }}%</span>@endif
          <span>{{ $to->format('d/m/Y') }}</span>
        </div>
      @endif
      <div class="yr-terms">
      @foreach ($year->semesters as $semester)
        <form method="POST" action="{{ route('admin.years.semester', $semester->id) }}" class="yr-term">
          @csrf
          <div class="yr-term-title">
            <strong>Học kỳ {{ $semester->number }}</strong>
            @if ($year->is_current && $today->betweenIncluded($semester->start_date, $semester->end_date))<span class="ds-badge ds-badge--ok">Đang diễn ra</span>@endif
            <small class="adm-muted" data-length></small>
          </div>
          <div>
            <label class="ds-label" for="s{{ $semester->id }}">Bắt đầu</label>
            <input type="date" class="form-control" id="s{{ $semester->id }}" name="start_date" value="{{ $semester->start_date->format('Y-m-d') }}" required>
          </div>
          <div>
            <label class="ds-label" for="e{{ $semester->id }}">Kết thúc</label>
            <input type="date" class="form-control" id="e{{ $semester->id }}" name="end_date" value="{{ $semester->end_date->format('Y-m-d') }}" required>
          </div>
          <button class="ds-btn ds-btn--soft" type="submit">Lưu ngày</button>
        </form>
      @endforeach
      </div>
    </div>
  </section>
@empty
  <section class="adm-card"><p class="adm-empty">Chưa có năm học nào.</p></section>
@endforelse
</div>
@endsection
