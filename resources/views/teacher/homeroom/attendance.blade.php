@extends('layouts.teacher')

@section('title', 'Điểm danh lớp '.$class->name)

@section('content')
@php
    $dateStr = $date->toDateString();
    $weekdays = [1 => 'Thứ Hai', 2 => 'Thứ Ba', 3 => 'Thứ Tư', 4 => 'Thứ Năm', 5 => 'Thứ Sáu', 6 => 'Thứ Bảy', 7 => 'Chủ nhật'];
    $weekday = $weekdays[$date->dayOfWeekIso];
    $statuses = \App\Enums\AttendanceStatus::cases();
    $showTable = $rows !== [] && ($editable || $recorded);
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Điểm danh lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">{{ $weekday }}, <strong>{{ $date->format('d/m/Y') }}</strong></span>
          @if ($lessonDay && ! $future)
            <span class="tch-meta-pill">{{ $recorded ? 'Đã điểm danh' : 'Chưa điểm danh' }}</span>
          @endif
        </div>
      </div>
    </div>
    <a class="tch-back-link" href="{{ route('teacher.homeroom.show', $class) }}">Về lớp chủ nhiệm</a>
  </div>

  <form class="d-flex flex-wrap align-items-end gap-2 mt-3" method="GET" action="{{ route('teacher.homeroom.attendance', $class) }}">
    <div>
      <label class="form-label fw-semibold small mb-1" for="att-date">Chọn ngày</label>
      <input class="form-control" id="att-date" name="date" type="date" value="{{ $dateStr }}" max="{{ $today->toDateString() }}">
    </div>
    <button class="btn btn-outline-primary" type="submit">Xem</button>
  </form>

  @if ($days !== [])
    <nav class="mt-3 d-flex flex-wrap gap-2" aria-label="Các ngày có tiết gần đây">
      @foreach ($days as $day)
        <a class="tch-back-link" href="{{ route('teacher.homeroom.attendance', ['schoolClass' => $class, 'date' => $day['date']->toDateString()]) }}"
           @if ($day['date']->toDateString() === $dateStr) aria-current="page" @endif>
          {{ $weekdays[$day['date']->dayOfWeekIso] }} {{ $day['date']->format('d/m') }} · {{ $day['recorded'] ? 'đã điểm danh' : 'chưa điểm danh' }}
        </a>
      @endforeach
    </nav>
  @endif
</div>

@if (! $lessonDay)
  <div class="tch-card text-center py-5">
    <p class="mb-1 fw-semibold">Không có tiết học</p>
    <p class="mb-0 text-secondary">Ngày {{ $date->format('d/m/Y') }} lớp không có tiết trong thời khóa biểu nên không điểm danh.</p>
  </div>
@elseif ($future)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Chưa tới ngày này, chưa điểm danh được.</p>
  </div>
@elseif (! $editable && ! $recorded)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Ngày này chưa được điểm danh và đã quá thời hạn bổ sung (chỉ điểm danh trong {{ $windowDays }} ngày gần nhất).</p>
  </div>
@elseif ($showTable)
  @if (! $editable)
    <p class="text-secondary small mb-3">Chỉ xem: đã quá thời hạn sửa (chỉ sửa được trong {{ $windowDays }} ngày gần nhất).</p>
  @else
    <p class="text-secondary small mb-3">Mặc định cả lớp có mặt. Chỉ chọn trạng thái cho em nghỉ hoặc đi muộn rồi bấm "Lưu điểm danh".</p>
  @endif

  <section class="tch-card tch-card-flush" aria-labelledby="h-att-sheet">
    <div class="tch-card-header">
      <h2 id="h-att-sheet" class="tch-card-header-title">Danh sách lớp</h2>
      <span class="tch-meta-pill">{{ count($rows) }} học sinh</span>
    </div>

    @if ($editable)
      <form method="POST" action="{{ route('teacher.homeroom.attendance.store', $class) }}">
        @csrf
        <input type="hidden" name="date" value="{{ $dateStr }}">
    @endif

    <div role="region" aria-label="Bảng điểm danh" tabindex="0" style="max-height: 36rem; overflow: auto;">
      <table class="table align-middle mb-0">
        <caption class="visually-hidden">Điểm danh ngày {{ $date->format('d/m/Y') }}, lớp {{ $class->name }}</caption>
        <thead>
          <tr>
            <th scope="col">Học sinh</th>
            <th scope="col">Trạng thái</th>
            <th scope="col">Ghi chú</th>
            <th scope="col">Cả học kỳ</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            @php
                $student = $row['student'];
                $current = old('entries.'.$student->id.'.status', $row['status']?->value ?? '');
                $note = old('entries.'.$student->id.'.note', $row['note'] ?? '');
                $c = $counts[$student->id] ?? ['excused' => 0, 'unexcused' => 0, 'late' => 0];
                $absent = $c['excused'] + $c['unexcused'];
            @endphp
            <tr>
              <th scope="row">
                <span class="score-code">{{ $student->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $student->full_name }}</span>
              </th>
              <td>
                @if ($editable)
                  <select class="form-select form-select-sm" name="entries[{{ $student->id }}][status]" aria-label="Trạng thái của {{ $student->full_name }}">
                    <option value="" @selected($current === '')>Có mặt</option>
                    @foreach ($statuses as $status)
                      <option value="{{ $status->value }}" @selected($current === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                  </select>
                @else
                  {{ $row['status']?->label() ?? 'Có mặt' }}
                @endif
              </td>
              <td>
                @if ($editable)
                  <input class="form-control form-control-sm" type="text" name="entries[{{ $student->id }}][note]" maxlength="{{ config('attendance.note_max_length', 255) }}"
                         value="{{ $note }}" aria-label="Ghi chú của {{ $student->full_name }}">
                @else
                  {{ $row['note'] ?? '' }}
                @endif
              </td>
              <td class="small text-secondary">
                @if ($absent === 0 && $c['late'] === 0)
                  —
                @else
                  Vắng {{ $absent }} buổi (có phép {{ $c['excused'] }}, không phép {{ $c['unexcused'] }}) · muộn {{ $c['late'] }} lần
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @if ($editable)
        <div class="p-3 border-top">
          <button class="btn btn-primary" type="submit">Lưu điểm danh</button>
        </div>
      </form>
    @endif
  </section>
@else
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Lớp chưa có học sinh nào để điểm danh.</p>
  </div>
@endif
@endsection
