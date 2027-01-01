@extends('layouts.teacher')

@section('title', 'Lịch dạy')

@section('content')
@php
    $weekdays = ['Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    $time = fn ($value): string => \Illuminate\Support\Carbon::parse($value)->format('H:i');
    $thisMonday = today()->startOfWeek();
    $offset = (int) round(($monday->copy()->startOfDay()->getTimestamp() - $thisMonday->getTimestamp()) / 604800);
    $weekLabel = match (true) {
        $offset === 0 => 'Tuần này',
        $offset === -1 => 'Tuần trước',
        $offset === 1 => 'Tuần sau',
        $offset < 0 => abs($offset).' tuần trước',
        default => $offset.' tuần sau',
    };
    $usedPeriods = collect($week['cells'])->flatMap(fn ($cells) => array_keys($cells))->map(fn ($n) => (int) $n);
    $lastUsed = (int) ($usedPeriods->max() ?? 0);
    $lateCount = $week['periods']->filter(fn ($period) => (int) $period->number > $lastUsed)->count();
    $stateText = [
        \App\Services\Teaching\TeacherScheduleService::CANCELLED => 'Tiết nghỉ',
        \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_OUT => 'Đã giao người khác dạy thay',
        \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_IN => 'Bạn dạy thay',
    ];
    $stateTone = [
        \App\Services\Teaching\TeacherScheduleService::CANCELLED => 'bad',
        \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_OUT => 'warn',
        \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_IN => 'warn',
    ];
@endphp

<header class="tch-card tch-sch-head">
  <div class="tch-sch-title">
    <span class="tch-sch-icon" aria-hidden="true">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    </span>
    <div>
      <h1 class="h3 fw-bold mb-1">Lịch dạy</h1>
      <div class="tch-meta-list">
        <span class="tch-meta-pill">Tuần <strong>{{ $monday->format('d/m/Y') }} – {{ $monday->copy()->addDays(5)->format('d/m/Y') }}</strong></span>
        <span class="tch-meta-pill">{{ $weekLabel }}</span>
      </div>
    </div>
  </div>

  <div class="tch-sch-tools">
    <nav class="tch-seg" aria-label="Chọn tuần">
      <a class="tch-seg-item" href="{{ route('teacher.schedule.index', ['date' => $previous]) }}">&lsaquo; Tuần trước</a>
      <a class="tch-seg-item" href="{{ route('teacher.schedule.index') }}" @if ($isCurrentWeek) aria-current="true" @endif>Tuần này</a>
      <a class="tch-seg-item" href="{{ route('teacher.schedule.index', ['date' => $next]) }}">Tuần sau &rsaquo;</a>
    </nav>

    <form class="tch-sch-pick" method="GET" action="{{ route('teacher.schedule.index') }}" data-tch-pick>
      <label class="tch-sch-pick-label" for="sch-date">Chọn ngày</label>
      <input class="form-control tch-sch-pick-input" id="sch-date" name="date" type="date" value="{{ $picked }}" required>
      <button class="btn btn-outline-primary" type="submit" data-tch-submit>Xem</button>
    </form>
  </div>
</header>

@if ($week['semester'] === null || $week['cells'] === [] || $week['periods']->isEmpty())
  <div class="tch-card text-center py-5">
    <p class="mb-1 fw-semibold">Không có tiết dạy trong tuần này</p>
    <p class="mb-0 text-secondary">Tuần này nằm ngoài học kỳ hoặc bạn chưa được xếp tiết nào.</p>
  </div>
@else
  <section class="tch-card tch-card-flush tch-sch-card" aria-labelledby="h-sch">
    <div class="tch-card-header">
      <h2 id="h-sch" class="tch-card-header-title">Thời khóa biểu tuần</h2>
    </div>

    <div class="tch-sch-wrap" data-sch-wrap>
      <div class="tch-sch-scroll" data-sch-scroll role="region" aria-label="Lịch dạy trong tuần" tabindex="0">
        <table class="tch-sch-table">
          <caption class="visually-hidden">Lịch dạy tuần {{ $monday->format('d/m/Y') }}</caption>
          <thead>
            <tr>
              <th scope="col" class="tch-sch-corner">Tiết</th>
              @foreach ($week['days'] as $index => $day)
                <th scope="col" class="@if ($day['is_today']) is-today @endif">
                  <span class="tch-sch-dow">{{ $weekdays[$index] }}, {{ $day['date']->format('d/m') }}</span>
                  @if ($day['is_today'])
                    <span class="ds-badge">Hôm nay</span>
                  @endif
                </th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($week['periods'] as $period)
              @php $late = (int) $period->number > $lastUsed; @endphp
              <tr @if ($late) data-sch-late hidden @endif data-start="{{ $time($period->start_time) }}" data-end="{{ $time($period->end_time) }}">
                <th scope="row" class="tch-sch-period">
                  <span class="tch-sch-pno">Tiết {{ $period->number }}</span>
                  <small>{{ $time($period->start_time) }}–{{ $time($period->end_time) }}</small>
                </th>
                @foreach ($week['days'] as $index => $day)
                  <td class="@if ($day['is_today']) is-today @endif" @if ($day['is_today']) data-sch-today @endif>
                    @forelse ($week['cells'][$index][(int) $period->number] ?? [] as $lesson)
                      @php
                          $off = in_array($lesson['status'], [\App\Services\Teaching\TeacherScheduleService::CANCELLED, \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_OUT], true);
                      @endphp
                      <div class="tch-slot @if ($off) is-off @elseif (isset($stateText[$lesson['status']])) is-sub @elseif ($lesson['recorded']) is-done @endif">
                        <span class="tch-slot-subject">{{ $lesson['subject'] }}</span>
                        <span class="tch-slot-class">Lớp {{ $lesson['class'] }}@if ($lesson['room'] !== null) · {{ $lesson['room'] }}@endif</span>
                        @if ($lesson['room_changed'])
                          <span class="ds-badge ds-badge--warn">Đổi phòng</span>
                        @endif
                        @if (isset($stateText[$lesson['status']]))
                          <span class="ds-badge ds-badge--{{ $stateTone[$lesson['status']] ?? 'warn' }}">{{ $stateText[$lesson['status']] }}</span>
                          @if ($lesson['cover_id'] !== null && $lesson['recorded'])
                            <span class="ds-badge ds-badge--ok">Đã điểm danh</span>
                          @endif
                        @elseif ($lesson['recorded'])
                          <span class="ds-badge ds-badge--ok">Đã điểm danh</span>
                        @endif
                        @if ($lesson['assignment_id'] !== null && $lesson['date']->toDateString() <= $today->toDateString())
                          <a class="btn btn-sm btn-outline-primary tch-slot-btn" href="{{ route('teacher.subject.attendance', ['assignment' => $lesson['assignment_id'], 'date' => $lesson['date']->toDateString(), 'period' => $period->number]) }}">
                            <span>Điểm danh tiết này</span>
                            <span class="visually-hidden"> lớp {{ $lesson['class'] }} môn {{ $lesson['subject'] }} ngày {{ $lesson['date']->format('d/m/Y') }}</span>
                          </a>
                        @elseif ($lesson['cover_id'] !== null && $lesson['date']->toDateString() <= $today->toDateString())
                          <a class="btn btn-sm btn-outline-primary tch-slot-btn" href="{{ route('teacher.cover.attendance', $lesson['cover_id']) }}">
                            <span>Điểm danh tiết này</span>
                            <span class="visually-hidden"> dạy thay lớp {{ $lesson['class'] }} môn {{ $lesson['subject'] }} ngày {{ $lesson['date']->format('d/m/Y') }}</span>
                          </a>
                        @endif
                      </div>
                    @empty
                      <span class="tch-sch-empty" aria-hidden="true">—</span>
                      <span class="visually-hidden">Không có tiết</span>
                    @endforelse
                  </td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <p class="tch-sch-hint">Bấm "Điểm danh tiết này" để điểm danh tiết của bạn, kể cả tiết bạn dạy thay (tiết nghỉ, tiết giao người khác dạy thay và ngày chưa tới thì không có nút).</p>
  </section>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/teacher-date-picker.js') }}" defer></script>
<script src="{{ asset('js/teacher-schedule.js') }}" defer></script>
@endpush
