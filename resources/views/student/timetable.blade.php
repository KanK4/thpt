@extends('layouts.student')

@section('title', 'Thời khóa biểu')

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-pages.css') }}">@endpush
@php
    $link = fn (string $date): string => route('student.timetable', ['student' => $student, 'date' => $date]);
    $cancelled = \App\Services\Timetable\TimetableLesson::CANCELLED;

    // Ma trận ngày x tiết, dựng từ các tiết có trong tuần.
    $grid = [];
    $times = [];
    $last = 0;
    foreach ($days as $index => $day) {
        foreach ($day['lessons'] as $lesson) {
            $grid[$index][$lesson->periodNumber][] = $lesson;
            $times[$lesson->periodNumber] ??= $lesson->startTime.'–'.$lesson->endTime;
            $last = max($last, $lesson->periodNumber);
        }
    }
    $periods = $last > 0 ? range(1, $last) : [];

    // Chia tiết vào buổi theo giờ bắt đầu (trước 12:00 là sáng). Tiết chưa biết giờ theo buổi của tiết liền trước.
    $sessions = ['sang' => [], 'chieu' => []];
    $current = 'sang';
    foreach ($periods as $number) {
        $start = substr($times[$number] ?? '', 0, 5);
        $current = $start === '' ? $current : ($start >= '12:00' ? 'chieu' : 'sang');
        $sessions[$current][] = $number;
    }
    $sessionNames = ['sang' => 'Buổi sáng', 'chieu' => 'Buổi chiều'];
    $columnCount = count($days) + 1;

    // Ô chọn ngày hiện đúng ngày đang xem.
    $raw = request()->query('date');
    $parsed = is_string($raw) ? \DateTime::createFromFormat('!Y-m-d', $raw) : false;
    $picked = ($parsed && $parsed->format('Y-m-d') === $raw)
        ? $raw
        : ($isCurrentWeek ? today()->toDateString() : $monday->toDateString());

    $thisMonday = \Illuminate\Support\Carbon::today()->startOfWeek();
    $offset = (int) round(($monday->copy()->startOfDay()->getTimestamp() - $thisMonday->getTimestamp()) / 604800);
    $weekLabel = match (true) {
        $offset === 0 => 'Tuần này',
        $offset === -1 => 'Tuần trước',
        $offset === 1 => 'Tuần sau',
        $offset < 0 => abs($offset).' tuần trước',
        default => $offset.' tuần sau',
    };
@endphp

<div class="head">
  <div>
    <h1>Thời khóa biểu</h1>
    <p class="muted">
      Tuần {{ $monday->format('d/m/Y') }} – {{ $monday->copy()->addDays(5)->format('d/m/Y') }}
      <span class="ds-badge {{ $offset === 0 ? 'ds-badge--ok' : 'ds-badge--warn' }}">{{ $weekLabel }}</span>
    </p>
  </div>
  <div class="filters">
    <nav aria-label="Chọn tuần">
      <a class="btn" href="{{ $link($previous) }}">Tuần trước</a>
      <a class="btn" href="{{ route('student.timetable', $student) }}" @if ($isCurrentWeek) aria-current="true" @endif>Tuần này</a>
      <a class="btn" href="{{ $link($next) }}">Tuần sau</a>
    </nav>
    <form class="tt-pick" method="GET" action="{{ route('student.timetable', $student) }}" data-tt-pick>
      <label class="ds-label" for="tt-date">Chọn ngày</label>
      <input class="ds-input" id="tt-date" type="date" name="date" value="{{ $picked }}" required>
      <button class="ds-btn ds-btn--soft" type="submit" data-tt-submit>Xem</button>
    </form>
  </div>
</div>

@if ($periods === [])
  <section class="ds-card tt-empty" role="status">
    <svg class="i" aria-hidden="true"><use href="#cal"/></svg>
    <p><b>Không có lịch học trong tuần này.</b></p>
    <p class="muted">Tuần này nằm ngoài học kỳ hoặc chưa được xếp thời khóa biểu.</p>
    @unless ($isCurrentWeek)
      <a class="ds-btn ds-btn--soft" href="{{ route('student.timetable', $student) }}">Về tuần này</a>
    @endunless
  </section>
@else
  <div class="tt-wrap">
    <table class="tt">
      <caption class="sr">Thời khóa biểu tuần {{ $monday->format('d/m/Y') }}</caption>
      <thead>
        <tr>
          <th scope="col" class="tt-th tt-corner">Tiết</th>
          @foreach ($days as $day)
            <th scope="col" @if ($day['is_today']) class="is-today" @endif>
              {{ $day['label'] }}, {{ $day['date']->format('d/m') }}
              @if ($day['is_today'])
                <span class="ds-badge">Hôm nay</span>
              @endif
            </th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @foreach ($sessions as $key => $numbers)
          <tr class="tt-session">
            <th scope="rowgroup" colspan="{{ $columnCount }}">{{ $sessionNames[$key] }}</th>
          </tr>

          @if ($numbers === [])
            <tr class="tt-rest">
              <th scope="row" class="tt-th"><span class="sr">{{ $sessionNames[$key] }}</span></th>
              @foreach ($days as $day)
                <td @if ($day['is_today']) class="is-today" @endif><span class="tt-none">Không có lịch học</span></td>
              @endforeach
            </tr>
          @else
            @php
                $dayHas = [];
                foreach ($days as $index => $day) {
                    $dayHas[$index] = collect($numbers)->contains(fn ($n) => ! empty($grid[$index][$n]));
                }
            @endphp
            @foreach ($numbers as $number)
              <tr>
                <th scope="row" class="tt-th">
                  <div class="tt-period">
                    <b>Tiết {{ $number }}</b>
                    @if (isset($times[$number]))
                      <small>{{ $times[$number] }}</small>
                    @endif
                  </div>
                </th>
                @foreach ($days as $index => $day)
                  <td @if ($day['is_today']) class="is-today" @endif>
                    @forelse ($grid[$index][$number] ?? [] as $lesson)
                      @include('student.partials.lesson-cell', ['lesson' => $lesson, 'cancelled' => $cancelled])
                    @empty
                      @if ($loop->parent->first && ! $dayHas[$index])
                        <span class="tt-none">Không có lịch học</span>
                      @else
                        <span class="tt-none" aria-hidden="true">—</span>
                        <span class="sr">Không có tiết</span>
                      @endif
                    @endforelse
                  </td>
                @endforeach
              </tr>
            @endforeach
          @endif
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="tt-days">
    @foreach ($days as $day)
      <section class="ds-card @if ($day['is_today']) is-today @endif" aria-labelledby="m-day-{{ $day['date']->format('Ymd') }}">
        <div class="row">
          <h2 id="m-day-{{ $day['date']->format('Ymd') }}">{{ $day['label'] }}, {{ $day['date']->format('d/m') }}</h2>
          @if ($day['is_today'])
            <span class="ds-badge">Hôm nay</span>
          @endif
        </div>
        @if ($day['lessons'] === [])
          <p class="muted">Không có lịch học.</p>
        @else
          <ul class="tt-list">
            @foreach ($day['lessons'] as $lesson)
              <li>
                <div class="tt-period">
                  <b>Tiết {{ $lesson->periodNumber }}</b>
                  <small>{{ $lesson->startTime }}–{{ $lesson->endTime }}</small>
                </div>
                @include('student.partials.lesson-cell', ['lesson' => $lesson, 'cancelled' => $cancelled])
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    @endforeach
  </div>
@endif

@push('scripts')
  <script src="{{ asset('js/student-pages.js') }}" defer></script>
  <script src="{{ asset('js/timetable-picker.js') }}"></script>
@endpush
@endsection