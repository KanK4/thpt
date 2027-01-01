@extends('layouts.teacher')

@section('title', 'Tổng quan')

@section('content')
@php
    $weekdays = [0 => 'Chủ nhật', 1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy'];
    $semester = $overview['semester'];
    $lessons = $overview['lessons'];
    $rows = $overview['rows'];
    $cancelled = \App\Services\Teaching\TeacherScheduleService::CANCELLED;
    $substitutedOut = \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_OUT;
    $substitutedIn = \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_IN;
@endphp

<section class="tch-home-hero" aria-labelledby="home-title">
  <div class="tch-home-hero-main">
    <span class="tch-hero-kicker">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      {{ $weekdays[$today->dayOfWeek] }}, {{ $today->format('d/m/Y') }}
    </span>
    <h1 id="home-title" class="tch-hero-title">Xin chào, {{ $teacher->full_name }}</h1>
    <p class="tch-hero-desc">
      @if ($semester)
        Học kỳ {{ $semester->number }} đang diễn ra.
      @else
        Chưa có học kỳ cho năm học hiện tại.
      @endif
      <span class="tch-home-sum">
        @if (count($lessons) > 0)
          Hôm nay bạn có {{ count($lessons) }} tiết dạy.
        @else
          Hôm nay bạn không có tiết dạy.
        @endif
      </span>
    </p>
    <div class="tch-home-hero-actions">
      <a class="tch-home-hero-btn is-solid" href="{{ route('teacher.scores.index') }}">Nhập điểm</a>
      <a class="tch-home-hero-btn" href="{{ route('teacher.schedule.index') }}">Lịch dạy cả tuần</a>
    </div>
  </div>
  <div class="tch-hero-stat tch-home-clock" role="timer" aria-label="Giờ hiện tại">
    <time class="tch-hero-stat-num" data-home-clock datetime="{{ now()->format('H:i') }}">{{ now()->format('H:i') }}</time>
    <span class="tch-hero-stat-label">Giờ hiện tại</span>
  </div>
</section>

<div class="tch-home-kpis">
  <a class="tch-home-kpi" href="{{ route('teacher.schedule.index') }}" style="--i:0">
    <span class="tch-home-kpi-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
    </span>
    <span class="tch-home-kpi-body">
      <b class="tch-home-kpi-num" data-count="{{ count($lessons) }}">{{ count($lessons) }}</b>
      <span class="tch-home-kpi-label">Tiết dạy hôm nay</span>
    </span>
  </a>
  <a class="tch-home-kpi is-warn" href="{{ route('teacher.scores.index') }}" style="--i:1">
    <span class="tch-home-kpi-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
    </span>
    <span class="tch-home-kpi-body">
      <b class="tch-home-kpi-num" data-count="{{ $overview['draft_total'] }}">{{ $overview['draft_total'] }}</b>
      <span class="tch-home-kpi-label">Ô điểm nháp chưa công bố</span>
    </span>
    @if ($overview['draft_total'] > 0)
      <span class="ds-badge ds-badge--warn tch-home-kpi-tag">Cần công bố</span>
    @else
      <span class="ds-badge ds-badge--ok tch-home-kpi-tag">Đã công bố hết</span>
    @endif
  </a>
  <a class="tch-home-kpi is-bad" href="{{ route('teacher.scores.index') }}" style="--i:2">
    <span class="tch-home-kpi-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 3 2 20h20Z"/><path d="M12 10v4M12 17.5v.01"/></svg>
    </span>
    <span class="tch-home-kpi-body">
      <b class="tch-home-kpi-num" data-count="{{ $overview['below_classes'] }}">{{ $overview['below_classes'] }}</b>
      <span class="tch-home-kpi-label">Lớp có học sinh dưới 5,0</span>
    </span>
    @if ($overview['below_classes'] > 0)
      <span class="ds-badge ds-badge--bad tch-home-kpi-tag">Cần theo dõi</span>
    @else
      <span class="ds-badge ds-badge--ok tch-home-kpi-tag">Ổn định</span>
    @endif
  </a>
</div>

<section class="tch-card tch-home-panel p-3 p-md-4 mb-4" aria-labelledby="today-title">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h2 id="today-title" class="h5 mb-0">Tiết dạy hôm nay</h2>
    <a class="btn btn-outline-primary btn-sm" href="{{ route('teacher.schedule.index') }}">Xem lịch dạy cả tuần</a>
  </div>

  @if ($lessons === [])
    <div class="tch-home-empty" role="status">
      <span class="tch-home-empty-icon" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"/></svg>
      </span>
      <p class="mb-0">Hôm nay bạn không có tiết dạy.</p>
    </div>
  @else
    <ol class="tch-tl" aria-label="Tiết dạy hôm nay">
      @foreach ($lessons as $lesson)
        @php
            $label = match ($lesson['status']) {
                $cancelled => 'Tiết nghỉ',
                $substitutedOut => 'Đã giao người khác dạy thay',
                $substitutedIn => $lesson['recorded'] ? 'Bạn dạy thay · đã điểm danh' : 'Bạn dạy thay',
                default => $lesson['recorded'] ? 'Đã điểm danh' : 'Chưa điểm danh',
            };
            $tone = match ($lesson['status']) {
                $cancelled => 'bad',
                $substitutedOut => 'warn',
                $substitutedIn => $lesson['recorded'] ? 'ok' : 'warn',
                default => $lesson['recorded'] ? 'ok' : 'warn',
            };
            $inactive = in_array($lesson['status'], [$cancelled, $substitutedOut], true);
        @endphp
        <li class="tch-lesson @if ($inactive) is-off @endif" style="--i:{{ $loop->index }}"
            @if ($lesson['start'] !== null && ! $inactive) data-start="{{ $lesson['start'] }}" data-end="{{ $lesson['end'] }}" @endif>
          <div class="tch-lesson-time">
            <strong>Tiết {{ $lesson['number'] }}</strong>
            <span>@if ($lesson['start'] !== null){{ $lesson['start'] }}–{{ $lesson['end'] }}@else — @endif</span>
          </div>
          <div class="tch-lesson-body">
            <p class="tch-lesson-title mb-1">{{ $lesson['subject'] }} <span class="tch-lesson-class">Lớp {{ $lesson['class'] }}@if ($lesson['room'] !== null) · {{ $lesson['room'] }}@endif</span></p>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span class="ds-badge ds-badge--{{ $tone }}">{{ $label }}</span>
              @if ($lesson['room_changed'])
                <span class="ds-badge ds-badge--warn">Đổi phòng</span>
              @endif
              <span class="ds-badge tch-live" data-live hidden></span>
            </div>
          </div>
          <div class="tch-lesson-action">
            @if ($lesson['assignment_id'] !== null)
              <a class="btn btn-primary btn-sm" href="{{ route('teacher.subject.attendance', ['assignment' => $lesson['assignment_id'], 'date' => $today->toDateString(), 'period' => $lesson['number']]) }}">Điểm danh</a>
            @elseif ($lesson['cover_id'] !== null)
              <a class="btn btn-primary btn-sm" href="{{ route('teacher.cover.attendance', $lesson['cover_id']) }}">Điểm danh</a>
            @endif
          </div>
        </li>
      @endforeach
    </ol>
  @endif
</section>

<section class="tch-card tch-home-panel p-3 p-md-4" aria-labelledby="classes-title">
  <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
    <div>
      <h2 id="classes-title" class="h5 mb-1">Điểm nháp và học sinh dưới 5,0 theo lớp</h2>
      <p class="text-body-secondary small mb-0">
        @if ($semester)
          Học kỳ {{ $semester->number }}. Số học sinh dưới 5,0 chỉ tính từ điểm đã công bố.
        @else
          Chưa có học kỳ cho năm học hiện tại.
        @endif
      </p>
    </div>
    @if ($rows !== [])
      <button type="button" class="tch-home-filter" data-home-filter aria-pressed="false" hidden>
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 5h18l-7 8v6l-4 2v-8Z"/></svg>
        Chỉ lớp có học sinh dưới 5,0
      </button>
    @endif
  </div>

  @if ($rows === [])
    <div class="tch-home-empty" role="status">
      <span class="tch-home-empty-icon" aria-hidden="true">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M3 7l9-4 9 4-9 4Z"/><path d="M7 9.5V15c0 1.5 2.2 3 5 3s5-1.5 5-3V9.5"/></svg>
      </span>
      <p class="mb-0">Bạn chưa được phân công lớp nào trong năm học hiện tại.</p>
    </div>
  @else
    @php $query = $semester ? ['semester' => $semester->id] : []; @endphp
    <div class="tch-class-grid" data-home-grid>
      @foreach ($rows as $row)
        <article class="tch-class" data-below="{{ (int) ($row['below_count'] ?? 0) }}" style="--i:{{ $loop->index }}">
          <header class="tch-class-head">
            <span class="tch-class-name">{{ $row['class'] }}</span>
            <span class="tch-class-subject">{{ $row['subject'] }}</span>
          </header>
          <dl class="tch-class-stats">
            <div>
              <dt>Điểm nháp</dt>
              <dd>
                <span class="tch-class-num">{{ $row['draft_count'] }}</span>
                @if ($row['draft_count'] > 0)
                  <span class="ds-badge ds-badge--warn">Chờ công bố</span>
                @endif
              </dd>
            </div>
            <div>
              <dt>Dưới 5,0</dt>
              <dd>
                @if ($row['commented'])
                  <span class="tch-class-num">—</span>
                  <span class="ds-badge">Môn nhận xét</span>
                @elseif ($row['below_count'] === null)
                  <span class="tch-class-num">—</span>
                @elseif ($row['below_count'] === 0)
                  <span class="tch-class-num">0</span>
                  <span class="ds-badge ds-badge--ok">Không có</span>
                @else
                  <span class="tch-class-num">{{ $row['below_count'] }}</span>
                  <span class="ds-badge ds-badge--bad">học sinh · Dưới 5,0</span>
                @endif
              </dd>
            </div>
          </dl>
          <div class="tch-class-actions">
            <a class="btn btn-outline-primary btn-sm" href="{{ route('teacher.scores.show', ['assignment' => $row['assignment']] + $query) }}">Nhập điểm</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('teacher.subject.stats', ['assignment' => $row['assignment']] + $query) }}">Thống kê</a>
          </div>
        </article>
      @endforeach
    </div>
    <p class="tch-home-filter-empty text-body-secondary mb-0" data-home-filter-empty role="status" hidden>Không có lớp nào có học sinh dưới 5,0.</p>
  @endif
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/teacher-home.js') }}" defer></script>
@endpush
