@extends('layouts.admin')

@section('title', 'Năm học và học kỳ')

@section('content')
<div class="ds-banner adm-banner mb-3">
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

<form method="POST" action="{{ route('admin.years.store') }}" class="adm-card mb-3">
  @csrf
  <div class="adm-card-head"><h2>Tạo năm học mới</h2></div>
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

@forelse ($years as $year)
  <section class="adm-card mb-3">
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
      <p class="adm-muted small">{{ $year->classes_count }} lớp</p>
      @foreach ($year->semesters as $semester)
        <form method="POST" action="{{ route('admin.years.semester', $semester->id) }}" class="adm-tt-filter mb-3">
          @csrf
          <strong class="adm-year-term">Học kỳ {{ $semester->number }}</strong>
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
  </section>
@empty
  <section class="adm-card"><p class="adm-empty">Chưa có năm học nào.</p></section>
@endforelse
@endsection
