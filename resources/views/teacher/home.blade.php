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

<section class="tch-card p-3 p-md-4 mb-4" aria-labelledby="home-title">
  <h1 id="home-title" class="h4 mb-1">Xin chào, {{ $teacher->full_name }}</h1>
  <p class="text-body-secondary mb-0">
    {{ $weekdays[$today->dayOfWeek] }}, {{ $today->format('d/m/Y') }}
    @if ($semester)
      · Học kỳ {{ $semester->number }}
    @endif
  </p>
</section>

<div class="row g-3 mb-4">
  <div class="col-12 col-md-4">
    <div class="tch-card p-3 h-100">
      <p class="fs-2 fw-bold mb-0">{{ count($lessons) }}</p>
      <p class="mb-0">Tiết dạy hôm nay</p>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="tch-card p-3 h-100">
      <p class="fs-2 fw-bold mb-0">{{ $overview['draft_total'] }}</p>
      <p class="mb-0">Ô điểm nháp chưa công bố</p>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <div class="tch-card p-3 h-100">
      <p class="fs-2 fw-bold mb-0">{{ $overview['below_classes'] }}</p>
      <p class="mb-0">Lớp có học sinh dưới 5,0</p>
    </div>
  </div>
</div>

<section class="tch-card p-3 p-md-4 mb-4" aria-labelledby="today-title">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <h2 id="today-title" class="h5 mb-0">Tiết dạy hôm nay</h2>
    <a class="btn btn-outline-primary btn-sm" href="{{ route('teacher.schedule.index') }}">Xem lịch dạy cả tuần</a>
  </div>

  @if ($lessons === [])
    <p class="mb-0" role="status">Hôm nay bạn không có tiết dạy.</p>
  @else
    <div class="table-responsive" role="region" tabindex="0" aria-label="Tiết dạy hôm nay">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Tiết</th>
            <th scope="col">Giờ</th>
            <th scope="col">Lớp</th>
            <th scope="col">Môn</th>
            <th scope="col">Trạng thái</th>
            <th scope="col"><span class="visually-hidden">Thao tác</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($lessons as $lesson)
            @php
                $label = match ($lesson['status']) {
                    $cancelled => 'Tiết nghỉ',
                    $substitutedOut => 'Đã giao người khác dạy thay',
                    $substitutedIn => 'Bạn dạy thay',
                    default => $lesson['recorded'] ? 'Đã điểm danh' : 'Chưa điểm danh',
                };
            @endphp
            <tr>
              <th scope="row">Tiết {{ $lesson['number'] }}</th>
              <td>@if ($lesson['start'] !== null){{ $lesson['start'] }}–{{ $lesson['end'] }}@else — @endif</td>
              <td>Lớp {{ $lesson['class'] }}</td>
              <td>{{ $lesson['subject'] }}</td>
              <td>{{ $label }}</td>
              <td class="text-end">
                @if ($lesson['assignment_id'] !== null)
                  <a class="btn btn-primary btn-sm" href="{{ route('teacher.subject.attendance', ['assignment' => $lesson['assignment_id'], 'date' => $today->toDateString(), 'period' => $lesson['number']]) }}">Điểm danh</a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="tch-card p-3 p-md-4" aria-labelledby="classes-title">
  <h2 id="classes-title" class="h5 mb-1">Điểm nháp và học sinh dưới 5,0 theo lớp</h2>
  <p class="text-body-secondary small mb-3">
    @if ($semester)
      Học kỳ {{ $semester->number }}. Số học sinh dưới 5,0 chỉ tính từ điểm đã công bố.
    @else
      Chưa có học kỳ cho năm học hiện tại.
    @endif
  </p>

  @if ($rows === [])
    <p class="mb-0" role="status">Bạn chưa được phân công lớp nào trong năm học hiện tại.</p>
  @else
    <div class="table-responsive" role="region" tabindex="0" aria-label="Điểm nháp và học sinh dưới 5,0 theo lớp">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Lớp</th>
            <th scope="col">Môn</th>
            <th scope="col">Điểm nháp</th>
            <th scope="col">Dưới 5,0</th>
            <th scope="col"><span class="visually-hidden">Thao tác</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>
              <th scope="row">{{ $row['class'] }}</th>
              <td>{{ $row['subject'] }}</td>
              <td>{{ $row['draft_count'] }}</td>
              <td>
                @if ($row['commented'])
                  Môn nhận xét
                @elseif ($row['below_count'] === null)
                  —
                @elseif ($row['below_count'] === 0)
                  0
                @else
                  <span class="badge text-bg-danger">{{ $row['below_count'] }} học sinh · Dưới 5,0</span>
                @endif
              </td>
              <td class="text-end">
                @php $query = $semester ? ['semester' => $semester->id] : []; @endphp
                <a class="btn btn-outline-primary btn-sm" href="{{ route('teacher.scores.show', ['assignment' => $row['assignment']] + $query) }}">Nhập điểm</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('teacher.subject.stats', ['assignment' => $row['assignment']] + $query) }}">Thống kê</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@endsection
