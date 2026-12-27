@extends('layouts.student')

@section('title', 'Lịch bài tập & kiểm tra')

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-pages.css') }}">@endpush
@php
    $upcoming = $homework['upcoming'];
    $past = $homework['past'];
    $weekdays = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ nhật'];
@endphp

<div class="head">
  <div>
    <h1>Lịch bài tập &amp; kiểm tra</h1>
    <p class="muted">Giáo viên báo cho lớp {{ $d['student']['class'] ?: (auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'của con' : 'của bạn') }}</p>
  </div>
</div>

@push('styles')<link rel="stylesheet" href="{{ asset('css/extras.css') }}">@endpush
@php
    $isOwner = auth()->user()->hasRole(\App\Enums\Role::Student);
    $upIds = collect($upcoming)->flatMap(fn ($day) => $day->items)->pluck('homeworkId');
    $upDone = $upIds->filter(fn ($id) => $done->has($id))->count();
@endphp
@if ($upIds->isNotEmpty())
  <div class="hw-prog" data-hw-progress>
    <b>{{ $upDone }}/{{ $upIds->count() }} đã làm</b>
    <div class="ds-progress" aria-hidden="true"><span style="width:{{ $upDone * 100 / $upIds->count() }}%"></span></div>
  </div>
@endif

@foreach ([['Sắp tới', $upcoming, false], ['Đã qua', $past, true]] as [$heading, $days, $isPast])
  @continue($isPast && $days === [])

  @if ($isPast)
    <details class="ds-card" aria-labelledby="h-past">
      <summary><h2 id="h-past" style="display:inline">Đã qua ({{ count($days) }} ngày)</h2></summary>
  @else
    <section class="ds-card sp-hw" aria-labelledby="h-upcoming">
      <h2 id="h-upcoming">Sắp tới</h2>
      @if ($days === [])
        <p class="muted">Chưa có lịch bài tập hoặc kiểm tra sắp tới.</p>
      @endif
  @endif

  @foreach ($days as $day)
    <h3 class="h6 fw-bold mt-3 mb-2">
      {{ $weekdays[$day->date->dayOfWeekIso] }}, {{ $day->date->format('d/m/Y') }}
      @if ($isPast)
        <span class="ds-badge">Đã qua</span>
      @elseif ($day->date->isToday())
        <span class="ds-badge ds-badge--warn">Hôm nay</span>
      @endif
    </h3>
    <ul class="list">
      @foreach ($day->items as $item)
        @php $isDone = $done->has($item->homeworkId); @endphp
        <li @class(['is-done' => $isDone])>
          <div class="row">
            <b>{{ $item->title }}</b>
            <div class="badges">
              <span class="ds-badge">{{ $item->kind->label() }}</span>
              @if ($item->periodNumber !== null)
                <span class="ds-badge">Tiết {{ $item->periodNumber }} · {{ $item->periodStart }}–{{ $item->periodEnd }}</span>
              @endif
            </div>
          </div>
          <small>{{ $item->subjectName }} · {{ $item->teacherName }}</small>
          @if ($item->description)
            <small>{{ $item->description }}</small>
          @endif
          @if ($isOwner)
            <form method="POST" action="{{ route('student.homework.done', [$student, $item->homeworkId]) }}" data-hw-toggle @if (! $isPast) data-upcoming @endif>
              @csrf
              <input type="hidden" name="done" value="{{ $isDone ? 0 : 1 }}">
              <button type="submit" class="hw-done" aria-pressed="{{ $isDone ? 'true' : 'false' }}"><i aria-hidden="true"></i><span>{{ $isDone ? 'Đã làm' : 'Đánh dấu đã làm' }}</span></button>
            </form>
          @elseif ($isDone)
            <small>Học sinh đã đánh dấu làm xong.</small>
          @endif
        </li>
      @endforeach
    </ul>
  @endforeach

  @if ($isPast)
    </details>
  @else
    </section>
  @endif
@endforeach
@push('scripts')
  <script src="{{ asset('js/student-pages.js') }}" defer></script>
  <script src="{{ asset('js/extras.js') }}" defer></script>
@endpush
@endsection
