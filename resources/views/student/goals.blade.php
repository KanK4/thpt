@extends('layouts.student')

@section('title', 'Mục tiêu')

@section('content')
@php
    $vn = fn (string $n): string => str_replace('.', ',', number_format((float) $n, 1, '.', ''));
    $link = fn (int $semesterId): string => route('student.goals', ['student' => $student, 'semester' => $semesterId]);
    $ended = $semester !== null && $semester->end_date->lt(today());
@endphp

<div class="head">
  <div>
    <h1>Mục tiêu học tập</h1>
    <p class="muted">Đặt mục tiêu điểm trung bình cho từng học kỳ</p>
    @if ($semester)
      <p class="muted">Đang xem: Học kỳ {{ $semester->number }}@if ($ended) (đã kết thúc)@endif</p>
    @endif
  </div>
  @if ($semesters->count() > 1)
    <div class="filters">
      <nav aria-label="Chọn học kỳ">
        @foreach ($semesters as $item)
          <a class="btn" href="{{ $link($item->id) }}" @if ($item->id === $semester?->id) aria-current="true" @endif>Học kỳ {{ $item->number }}</a>
        @endforeach
      </nav>
    </div>
  @endif
</div>

@if (session('status'))
  <div class="ds-alert ds-alert--ok" role="status">
    <svg class="i" aria-hidden="true"><use href="#info"/></svg>
    <div><b>Đã xong</b><p>{{ session('status') }}</p></div>
  </div>
@endif

@if ($errors->any())
  <div class="ds-alert ds-alert--bad" role="alert">
    <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
    <div>
      <b>Chưa lưu được</b>
      @foreach ($errors->all() as $message)
        <p>{{ $message }}</p>
      @endforeach
    </div>
  </div>
@endif

@if ($semester === null)
  <section class="ds-card"><p class="muted">Trường chưa có học kỳ nào.</p></section>
@else
  <section class="ds-card" aria-labelledby="h-goals">
    <h2 id="h-goals">Mục tiêu của học kỳ {{ $semester->number }}</h2>
    @if ($goals->isEmpty())
      <p class="muted">Bạn chưa đặt mục tiêu cho học kỳ này.</p>
    @else
      <ul class="items">
        @foreach ($goals as $goal)
          <li class="item">
            <b>{{ $goal->subject?->name ?? 'Điểm trung bình chung' }}</b>
            <div class="item-end">
              <span class="target">{{ $vn($goal->target_value) }}</span>
              @if ($canManage)
                <form method="POST" action="{{ route('student.goals.destroy', [$student, $goal]) }}">
                  @csrf
                  @method('DELETE')
                  <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" aria-label="Xóa mục tiêu {{ $goal->subject?->name ?? 'điểm trung bình chung' }}">Xóa</button>
                </form>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  @if ($canManage && ! $ended)
    <section class="ds-card" aria-labelledby="h-form">
      <h2 id="h-form">Đặt hoặc sửa mục tiêu</h2>
      <form method="POST" action="{{ route('student.goals.store', $student) }}">
        @csrf
        <input type="hidden" name="semester_id" value="{{ $semester->id }}">
        <div class="form-grid">
          <div class="field">
            <label for="subject_id">Áp dụng cho</label>
            <select id="subject_id" name="subject_id">
              <option value="">Điểm trung bình chung</option>
              @foreach ($subjects as $subject)
                <option value="{{ $subject->id }}" @selected((string) old('subject_id') === (string) $subject->id)>{{ $subject->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="field">
            <label for="target_value">Mục tiêu (từ 1,0 đến 10,0)</label>
            <input id="target_value" name="target_value" type="text" inputmode="decimal" autocomplete="off" value="{{ old('target_value') }}" required @if ($errors->has('target_value')) aria-invalid="true" @endif>
          </div>
        </div>
        <button class="ds-btn ds-btn--primary" type="submit">Lưu mục tiêu</button>
      </form>
      <p class="note">Đặt lại cho cùng một môn thì mục tiêu cũ được thay bằng mục tiêu mới.</p>
    </section>
  @elseif ($canManage && $ended)
    <p class="note">Học kỳ này đã kết thúc nên không đặt mục tiêu mới được.</p>
  @endif
@endif
@endsection