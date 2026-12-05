@extends('layouts.student')

@section('title', 'Thời khóa biểu')

@section('content')
@php
    $link = fn (string $date): string => route('student.timetable', ['student' => $student, 'date' => $date]);
    $cancelled = \App\Services\Timetable\TimetableLesson::CANCELLED;
@endphp

<div class="head">
  <div>
    <h1>Thời khóa biểu</h1>
    <p class="muted">Tuần {{ $monday->format('d/m/Y') }} – {{ $monday->addDays(5)->format('d/m/Y') }}</p>
  </div>
  <div class="filters">
    <nav aria-label="Chọn tuần">
      <a class="btn" href="{{ $link($previous) }}">Tuần trước</a>
      <a class="btn" href="{{ route('student.timetable', $student) }}" @if ($isCurrentWeek) aria-current="true" @endif>Tuần này</a>
      <a class="btn" href="{{ $link($next) }}">Tuần sau</a>
    </nav>
  </div>
</div>

<div class="grid">
  @foreach ($days as $day)
    <section class="ds-card @if ($day['is_today']) is-today @endif" aria-labelledby="day-{{ $day['date']->format('Ymd') }}">
      <div class="row">
        <h2 id="day-{{ $day['date']->format('Ymd') }}">{{ $day['label'] }}, {{ $day['date']->format('d/m') }}</h2>
        @if ($day['is_today'])
          <span class="ds-badge">Hôm nay</span>
        @endif
      </div>
      @if ($day['lessons'] === [])
        <p class="muted">Không có tiết học.</p>
      @else
        <ul class="list">
          @foreach ($day['lessons'] as $lesson)
            <li>
              <div class="row">
                <b>{{ $lesson->subjectName }}</b>
                <div class="badges">
                  <span class="ds-badge">Tiết {{ $lesson->periodNumber }} · {{ $lesson->startTime }}–{{ $lesson->endTime }}</span>
                  @if ($lesson->statusLabel())
                    <span class="ds-badge {{ $lesson->status === $cancelled ? 'ds-badge--bad' : 'ds-badge--warn' }}">{{ $lesson->statusLabel() }}</span>
                  @endif
                </div>
              </div>
              <small>{{ $lesson->teacherName }}@if ($lesson->roomName) · Phòng {{ $lesson->roomName }}@endif</small>
              @if ($lesson->note)
                <small>{{ $lesson->note }}</small>
              @endif
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  @endforeach
</div>
@endsection