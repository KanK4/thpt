@extends('layouts.student')

@section('title', 'Mục tiêu')

@section('content')
@php
    $vn = fn (string $n): string => str_replace('.', ',', number_format((float) $n, 1, '.', ''));
    $link = fn (int $semesterId): string => route('student.goals', ['student' => $student, 'semester' => $semesterId]);
    $ended = $semester !== null && $semester->end_date->lt(today());

    $general = $goals->first(fn ($goal) => $goal->subject_id === null);
    $subjectGoals = $goals->filter(fn ($goal) => $goal->subject_id !== null)->values();

    $termItems = $semesters->map(fn ($item) => [
        'label' => 'Học kỳ '.$item->number,
        'url' => $link($item->id),
        'active' => $item->id === $semester?->id,
        'available' => true,
    ])->all();
@endphp

<div class="head">
  <div>
    <h1>Mục tiêu học tập</h1>
    <p class="muted">Đặt mục tiêu điểm trung bình cho từng học kỳ</p>
    @if ($semester)
      <p class="muted">
        Đang xem: Học kỳ {{ $semester->number }} · {{ $semester->academicYear->name }}
        @if ($ended)
          <span class="ds-badge ds-badge--warn"><svg class="i" aria-hidden="true"><use href="#info"/></svg>Đã kết thúc</span>
        @endif
      </p>
    @endif
  </div>
  @if ($semesters->count() > 1)
    <div class="filters filters--row">
      @include('student.partials.filter-dropdown', ['title' => 'Học kỳ', 'items' => $termItems])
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
  <section class="ds-card tt-empty">
    <svg class="i" aria-hidden="true"><use href="#target"/></svg>
    <p class="muted">Trường chưa có học kỳ nào.</p>
  </section>
@else
  <section class="ds-card" aria-labelledby="h-goals">
    <div class="goal-head">
      <h2 id="h-goals">Mục tiêu của học kỳ {{ $semester->number }}</h2>
      <span class="ds-badge">{{ $goals->count() }} mục tiêu</span>
    </div>

    @if ($goals->isEmpty())
      <div class="tt-empty">
        <svg class="i" aria-hidden="true"><use href="#target"/></svg>
        <p class="muted">Bạn chưa đặt mục tiêu cho học kỳ này.</p>
      </div>
    @else
      @if ($general)
        <article class="ds-card goal-hero">
          <span class="tile" aria-hidden="true"><svg class="i"><use href="#target"/></svg></span>
          <div class="goal-hero-main">
            <p class="goal-label">Điểm trung bình chung</p>
            <p class="goal-val"><b>{{ $vn($general->target_value) }}</b><small>/ 10</small></p>
          </div>
          @if ($canManage)
            @include('student.partials.goal-delete', ['goal' => $general, 'name' => 'điểm trung bình chung'])
          @endif
        </article>
      @else
        <div class="goal-hero goal-hero--empty">
          <span class="tile" aria-hidden="true"><svg class="i"><use href="#target"/></svg></span>
          <div class="goal-hero-main">
            <p class="goal-label">Chưa đặt mục tiêu điểm trung bình chung.</p>
            <p class="note">Hãy đặt một con số chung cho cả học kỳ ở khung bên dưới.</p>
          </div>
        </div>
      @endif

      @if ($subjectGoals->isNotEmpty())
        <ul class="goal-grid" aria-label="Mục tiêu từng môn">
          @foreach ($subjectGoals as $goal)
            <li class="goal-card">
              <div class="goal-card-top">
                <span class="tile tile--sm" aria-hidden="true"><svg class="i"><use href="#book"/></svg></span>
                <b title="{{ $goal->subject?->name }}">{{ $goal->subject?->name }}</b>
              </div>
              <p class="goal-val"><b>{{ $vn($goal->target_value) }}</b><small>/ 10</small></p>
              @if ($canManage)
                @include('student.partials.goal-delete', ['goal' => $goal, 'name' => $goal->subject?->name])
              @endif
            </li>
          @endforeach
        </ul>
      @endif
    @endif
  </section>

  @if ($canManage && ! $ended)
    <section class="ds-card" aria-labelledby="h-form">
      <h2 id="h-form">Đặt hoặc sửa mục tiêu</h2>
      <form method="POST" action="{{ route('student.goals.store', $student) }}">
        @csrf
        <input type="hidden" name="semester_id" value="{{ $semester->id }}">
        <div class="goal-form">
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
            <input id="target_value" name="target_value" type="text" inputmode="decimal" autocomplete="off" placeholder="Ví dụ: 8,5" value="{{ old('target_value') }}" required @if ($errors->has('target_value')) aria-invalid="true" @endif>
          </div>
          <button class="ds-btn ds-btn--primary" type="submit">Lưu mục tiêu</button>
        </div>
      </form>
      <p class="note">Đặt lại cho cùng một môn thì mục tiêu cũ được thay bằng mục tiêu mới.</p>
    </section>
  @elseif ($canManage && $ended)
    <p class="note">Học kỳ này đã kết thúc nên không đặt mục tiêu mới được.</p>
  @endif
@endif
@endsection