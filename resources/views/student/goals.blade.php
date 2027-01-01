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

    // Tiến độ theo học kỳ đang xem. Kỳ chưa có điểm công bố thì DashboardService trả về kỳ khác,
    // nên chỉ giữ tiến độ của đúng các mục tiêu đang hiện.
    $progress = collect($d['goals'])->keyBy('goal_id')->only($goals->pluck('id'));
    $general = $goals->first(fn ($goal) => $goal->subject_id === null);
    $subjectGoals = $goals->filter(fn ($goal) => $goal->subject_id !== null)->values();

    $termItems = $semesters->map(fn ($item) => [
        'label' => 'Học kỳ '.$item->number,
        'url' => $link($item->id),
        'active' => $item->id === $semester?->id,
        'available' => true,
    ])->all();
    $doneCount = $subjectGoals->filter(fn ($goal) => $progress->get($goal->id)['reached'] ?? false)->count();
    $canEdit = $canManage && $semester !== null && ! $ended;
@endphp

<div class="mt-page">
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

<div class="mt-toasts">
  @if (session('status'))
    <div class="ds-alert ds-alert--ok mt-toast" role="status" data-life="4000">
      <svg class="i" aria-hidden="true"><use href="#info"/></svg>
      <div><b>Đã xong</b><p>{{ session('status') }}</p></div>
    </div>
  @endif
  @if ($errors->any())
    <div class="ds-alert ds-alert--bad mt-toast" role="alert" data-life="8000">
      <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
      <div>
        <b>Chưa lưu được</b>
        @foreach ($errors->all() as $message)
          <p>{{ $message }}</p>
        @endforeach
      </div>
    </div>
  @endif
</div>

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
        <div class="mt-actions">
          @if ($canEdit)
            <button type="button" class="ds-btn ds-btn--soft ds-btn--sm mt-edit" data-subject="" data-value="{{ $vn($general->target_value) }}" aria-label="Sửa mục tiêu điểm trung bình chung" hidden>Sửa</button>
          @endif
          @include('student.partials.goal-delete', ['goal' => $general, 'name' => 'điểm trung bình chung'])
        </div>
      @endif
    </div>
    @if ($subjectGoals->isNotEmpty() && $progress->isNotEmpty())
      <div class="mt-score">
        <p><b>{{ $doneCount }}</b><span>/{{ $subjectGoals->count() }}</span></p>
        <small>môn đã đạt mục tiêu</small>
        <div class="mt-dots" aria-hidden="true">
          @foreach ($subjectGoals as $goal)<i @class(['is-on' => $progress->get($goal->id)['reached'] ?? false])></i>@endforeach
        </div>
      </div>
    @endif
  </section>

  <div class="gl-layout {{ $canManage && ! $ended ? '' : 'gl-layout--one' }}">
    <section aria-labelledby="h-goals">
      <h2 id="h-goals">Mục tiêu từng môn ({{ $subjectGoals->count() }})</h2>
      @if ($subjectGoals->isEmpty())
        <p class="gl-empty">Chưa có mục tiêu môn nào cho học kỳ này.</p>
      @endif
      @if ($subjectGoals->isNotEmpty() || $canEdit)
        <ul class="gl-grid">
          @foreach ($subjectGoals as $goal)
            @php
              $row = $progress->get($goal->id);
              $now = $row['current'] ?? null;
            @endphp
            <li class="gl-card {{ ($row['reached'] ?? false) ? 'is-done' : '' }}">
              <div class="gl-card-top">
                <h3>{{ $goal->subject?->name }}</h3>
                @if ($now !== null)
                  <span class="ds-badge">{{ $row['reached'] ? 'Đã đạt' : 'Còn '.$row['remaining'] }}</span>
                @endif
              </div>
              <dl class="mt-pair">
                <div><dt>Hiện tại</dt><dd>{{ $now === null ? '—' : $vn($now) }}</dd></div>
                <div><dt>Mục tiêu</dt><dd class="gl-num" data-count="{{ $goal->target_value }}">{{ $vn($goal->target_value) }}</dd></div>
              </dl>
              <div class="mt-scale" aria-hidden="true">
                <div class="gl-bar"><i style="--p:{{ $now === null ? 0 : min(100, (float) $now * 10) }}%"></i></div>
                <u style="left:{{ min(100, (float) $goal->target_value * 10) }}%"></u>
              </div>
              <div class="mt-ends" aria-hidden="true"><span>0</span><span>5</span><span>10</span></div>
              <p class="gl-note">
                @if ($now === null)
                  Chưa có điểm công bố
                @else
                  {{ $row['provisional'] ? 'Điểm hiện tại đang tạm tính' : 'Điểm đã công bố' }}
                @endif
              </p>
              @if ($canManage)
                <div class="mt-actions">
                  @if ($canEdit)
                    <button type="button" class="ds-btn ds-btn--soft ds-btn--sm mt-edit" data-subject="{{ $goal->subject_id }}" data-value="{{ $vn($goal->target_value) }}" aria-label="Sửa mục tiêu {{ $goal->subject?->name }}" hidden>Sửa</button>
                  @endif
                  @include('student.partials.goal-delete', ['goal' => $goal, 'name' => $goal->subject?->name])
                </div>
              @endif
            </li>
          @endforeach
          @if ($canEdit)
            <li class="mt-slot">
              <a class="mt-add" href="#subject_id"><span class="mt-plus" aria-hidden="true"></span><b>Thêm mục tiêu môn</b><small>Chọn môn và điểm muốn đạt</small></a>
            </li>
          @endif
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
</div>
@endsection
