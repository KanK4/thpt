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
    $stateText = [
        \App\Services\Teaching\TeacherScheduleService::CANCELLED => 'Tiết nghỉ',
        \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_OUT => 'Đã giao người khác dạy thay',
        \App\Services\Teaching\TeacherScheduleService::SUBSTITUTED_IN => 'Bạn dạy thay',
    ];
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 16 16" focusable="false">
          <path fill="currentColor" d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/>
        </svg>
      </div>
      <div>
        <h1 class="h3 fw-bold mb-1">Lịch dạy</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Tuần <strong>{{ $monday->format('d/m/Y') }} – {{ $monday->copy()->addDays(5)->format('d/m/Y') }}</strong></span>
          <span class="tch-meta-pill">{{ $weekLabel }}</span>
        </div>
      </div>
    </div>

    <nav class="d-flex flex-wrap gap-2" aria-label="Chọn tuần">
      <a class="btn btn-outline-primary" href="{{ route('teacher.schedule.index', ['date' => $previous]) }}">Tuần trước</a>
      <a class="btn btn-outline-primary" href="{{ route('teacher.schedule.index') }}" @if ($isCurrentWeek) aria-current="true" @endif>Tuần này</a>
      <a class="btn btn-outline-primary" href="{{ route('teacher.schedule.index', ['date' => $next]) }}">Tuần sau</a>
    </nav>
  </div>

  <form class="d-flex flex-wrap align-items-end gap-2 mt-3" method="GET" action="{{ route('teacher.schedule.index') }}">
    <div>
      <label class="form-label fw-semibold small mb-1" for="sch-date">Chọn ngày</label>
      <input class="form-control" id="sch-date" name="date" type="date" value="{{ $picked }}" required>
    </div>
    <button class="btn btn-outline-primary" type="submit">Xem</button>
  </form>
</div>

@if ($week['semester'] === null || $week['cells'] === [] || $week['periods']->isEmpty())
  <div class="tch-card text-center py-5">
    <p class="mb-1 fw-semibold">Không có tiết dạy trong tuần này</p>
    <p class="mb-0 text-secondary">Tuần này nằm ngoài học kỳ hoặc bạn chưa được xếp tiết nào.</p>
  </div>
@else
  <p class="text-secondary small mb-3">Bấm "Điểm danh tiết này" để điểm danh tiết của chính bạn (tiết nghỉ, tiết giao người khác dạy thay và ngày chưa tới thì không có nút).</p>

  <section class="tch-card tch-card-flush" aria-labelledby="h-sch">
    <div class="tch-card-header">
      <h2 id="h-sch" class="tch-card-header-title">Thời khóa biểu tuần</h2>
    </div>

    <div role="region" aria-label="Lịch dạy trong tuần" tabindex="0" style="overflow: auto;">
      <table class="table align-middle mb-0" style="min-width: 60rem; table-layout: fixed;">
        <caption class="visually-hidden">Lịch dạy tuần {{ $monday->format('d/m/Y') }}</caption>
        <thead>
          <tr>
            <th scope="col" style="width: 6.5rem;">Tiết</th>
            @foreach ($week['days'] as $index => $day)
              <th scope="col" @if ($day['is_today']) style="background: var(--soft);" @endif>
                {{ $weekdays[$index] }}, {{ $day['date']->format('d/m') }}
                @if ($day['is_today'])
                  <span class="tch-meta-pill">Hôm nay</span>
                @endif
              </th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach ($week['periods'] as $period)
            <tr>
              <th scope="row">
                <span class="fw-bold d-block">Tiết {{ $period->number }}</span>
                <small class="text-secondary fw-normal">{{ $time($period->start_time) }}–{{ $time($period->end_time) }}</small>
              </th>
              @foreach ($week['days'] as $index => $day)
                <td @if ($day['is_today']) style="background: var(--soft);" @endif>
                  @forelse ($week['cells'][$index][(int) $period->number] ?? [] as $lesson)
                    <div class="mb-2">
                      <span class="fw-semibold d-block">{{ $lesson['subject'] }}</span>
                      <span class="small text-secondary d-block">Lớp {{ $lesson['class'] }}</span>
                      @if (isset($stateText[$lesson['status']]))
                        <span class="tch-meta-pill">{{ $stateText[$lesson['status']] }}</span>
                      @elseif ($lesson['recorded'])
                        <span class="tch-meta-pill">Đã điểm danh</span>
                      @endif
                      @if ($lesson['assignment_id'] !== null && $lesson['date']->toDateString() <= $today->toDateString())
                        <a class="btn btn-sm btn-outline-primary mt-1" href="{{ route('teacher.subject.attendance', ['assignment' => $lesson['assignment_id'], 'date' => $lesson['date']->toDateString(), 'period' => $period->number]) }}">
                          <span>Điểm danh tiết này</span>
                          <span class="visually-hidden"> lớp {{ $lesson['class'] }} môn {{ $lesson['subject'] }} ngày {{ $lesson['date']->format('d/m/Y') }}</span>
                        </a>
                      @endif
                    </div>
                  @empty
                    <span class="text-secondary" aria-hidden="true">—</span>
                    <span class="visually-hidden">Không có tiết</span>
                  @endforelse
                </td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@endif
@endsection
