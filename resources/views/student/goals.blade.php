@extends('layouts.student')

@section('title', 'Mục tiêu')

@push('scripts')
<script src="{{ asset('js/student-goals.js') }}" defer></script>
@endpush

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-goals.css') }}">@endpush
@php
    $vn = fn (string $n): string => str_replace('.', ',', number_format((float) $n, 1, '.', ''));
    $link = fn (int $semesterId): string => route('student.goals', ['student' => $student, 'semester' => $semesterId]);
    $ended = $semester !== null && $semester->end_date->lt(today());

    // Tiến độ chỉ có cho học kỳ đang chạy (từ DashboardService); kỳ khác chỉ hiện con số mục tiêu.
    $progress = collect($d['goals'])->keyBy('goal_id');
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
  @php $g = $general ? $progress->get($general->id) : null; @endphp
  <section class="gl-hero" aria-label="Mục tiêu điểm trung bình chung">
    <div class="gl-ring {{ ($g['reached'] ?? false) ? 'is-done' : '' }}">
      <svg viewBox="0 0 120 120" aria-hidden="true">
        <circle cx="60" cy="60" r="52"/>
        <circle class="gl-arc" cx="60" cy="60" r="52" pathLength="100" style="--p:{{ $g['percent'] ?? 0 }}"/>
      </svg>
      <p><b @if ($general) data-count="{{ $general->target_value }}" @endif>{{ $general ? $vn($general->target_value) : '?' }}</b><small>mục tiêu</small></p>
    </div>
    <div class="gl-hero-text">
      <h2>Điểm trung bình chung</h2>
      @if (! $general)
        <p>{{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'Con' : 'Bạn' }} chưa đặt mục tiêu chung cho học kỳ này.</p>
      @elseif (($g['current'] ?? null) === null)
        <p>Chưa có điểm công bố để so sánh.</p>
      @else
        <p class="gl-big">{{ $g['reached'] ? (auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'Con' : 'Bạn').' đã đạt mục tiêu!' : 'Còn '.$g['remaining'].' điểm nữa' }}</p>
        <p>Hiện tại {{ $vn($g['current']) }}{{ $g['provisional'] ? ' (tạm tính)' : '' }}, đạt {{ $g['percent'] }}%</p>
      @endif
      @if ($general && $canManage)
        @include('student.partials.goal-delete', ['goal' => $general, 'name' => 'điểm trung bình chung'])
      @endif
    </div>
  </section>

  <div class="gl-layout {{ $canManage && ! $ended ? '' : 'gl-layout--one' }}">
    <section aria-labelledby="h-goals">
      <h2 id="h-goals">Mục tiêu từng môn ({{ $subjectGoals->count() }})</h2>
      @if ($subjectGoals->isEmpty())
        <p class="gl-empty">Chưa có mục tiêu môn nào cho học kỳ này.</p>
      @else
        <ul class="gl-grid">
          @foreach ($subjectGoals as $goal)
            @php $row = $progress->get($goal->id); @endphp
            <li class="gl-card {{ ($row['reached'] ?? false) ? 'is-done' : '' }}" style="--i:{{ $loop->index }}">
              <div class="gl-card-top">
                <h3>{{ $goal->subject?->name }}</h3>
                <b class="gl-num" data-count="{{ $goal->target_value }}">{{ $vn($goal->target_value) }}</b>
              </div>
              <div class="gl-bar" aria-hidden="true"><i style="--p:{{ $row['percent'] ?? 0 }}%"></i></div>
              <p class="gl-note">
                @if (($row['current'] ?? null) === null)
                  Chưa có điểm công bố
                @else
                  Hiện tại {{ $vn($row['current']) }}{{ $row['provisional'] ? ' (tạm tính)' : '' }}. {{ $row['reached'] ? 'Đã đạt' : 'Còn '.$row['remaining'] }}
                @endif
              </p>
              @if ($canManage)
                @include('student.partials.goal-delete', ['goal' => $goal, 'name' => $goal->subject?->name])
              @endif
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    @if ($canManage && ! $ended)
      <section class="ds-card gl-form" aria-labelledby="h-form">
        <h2 id="h-form">Đặt hoặc sửa mục tiêu</h2>
        <form method="POST" action="{{ route('student.goals.store', $student) }}">
          @csrf
          <input type="hidden" name="semester_id" value="{{ $semester->id }}">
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
            <input class="gl-range" type="range" min="1" max="10" step="0.1" value="8" aria-label="Kéo để chọn điểm" hidden>
            <div class="gl-chips" hidden>
              @foreach (['6,5', '8,0', '9,0'] as $v)<button type="button" data-v="{{ $v }}">{{ $v }}</button>@endforeach
            </div>
          </div>
          <button class="ds-btn ds-btn--primary" type="submit">Lưu mục tiêu</button>
        </form>
        <p class="note">Đặt lại cho cùng một môn sẽ thay mục tiêu cũ.</p>
      </section>
    @elseif ($canManage)
      <p class="note">Học kỳ này đã kết thúc nên không đặt mục tiêu mới được.</p>
    @endif
  </div>
@endif
@endsection
