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

@include('teacher.homeroom._tabs', ['active' => 'attendance'])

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

  @if ($leaveNames !== [])
    <div class="alert alert-info" role="status">Có đơn xin nghỉ đã duyệt: {{ implode(', ', $leaveNames) }}.@if (! $recorded && $editable) Đã chọn sẵn "Vắng có phép", bấm "Lưu điểm danh" để ghi nhận.@endif</div>
  @endif

  <section class="tch-card tch-card-flush cmt-card att-card" data-att aria-labelledby="h-att-sheet">
    <div class="tch-card-header">
      <h2 id="h-att-sheet" class="tch-card-header-title">Danh sách lớp</h2>
      <span class="tch-meta-pill">{{ count($rows) }} học sinh</span>
    </div>

    @if ($editable)
      <form method="POST" action="{{ route('teacher.homeroom.attendance.store', $class) }}">
        @csrf
        <input type="hidden" name="date" value="{{ $dateStr }}">
    @endif

    <div class="att-bar cmt-toolbar" data-att-bar>
      <div class="att-summary" aria-live="polite">
        <span class="att-sum att-sum--ok">Có mặt <strong data-att-sum="">{{ count($rows) }}</strong></span>
        @foreach ($statuses as $status)
          <span class="att-sum att-sum--{{ $status->value }}">{{ $status->label() }} <strong data-att-sum="{{ $status->value }}">0</strong></span>
        @endforeach
      </div>
      @if ($editable)
        <div class="cmt-actions">
          <button type="button" class="btn btn-outline-primary" data-att-allpresent>Cả lớp có mặt</button>
          <button class="btn btn-primary" type="submit">Lưu điểm danh</button>
        </div>
      @endif
    </div>

    <div class="cmt-list" role="list" aria-label="Danh sách điểm danh">
      <p class="visually-hidden">Điểm danh ngày {{ $date->format('d/m/Y') }}, lớp {{ $class->name }}</p>
      @foreach ($rows as $row)
        @php
            $student = $row['student'];
            $current = old('entries.'.$student->id.'.status', $row['status']?->value ?? '');
            $note = old('entries.'.$student->id.'.note', $row['note'] ?? '');
            $c = $counts[$student->id] ?? ['excused' => 0, 'unexcused' => 0, 'late' => 0];
            $absent = $c['excused'] + $c['unexcused'];
        @endphp
        <article class="att-item" role="listitem" data-att-item data-status="{{ $current }}">
          <div class="cmt-student">
            <span class="score-code">{{ $student->student_code }}</span>
            <span class="cmt-name">{{ $student->full_name }}</span>
          </div>
          @if ($editable)
            <div class="att-status" role="group" aria-label="Trạng thái của {{ $student->full_name }}">
              <button type="button" class="att-chip" data-value="" aria-pressed="{{ $current === '' ? 'true' : 'false' }}">Có mặt</button>
              @foreach ($statuses as $status)
                <button type="button" class="att-chip att-chip--{{ $status->value }}" data-value="{{ $status->value }}" aria-pressed="{{ $current === $status->value ? 'true' : 'false' }}">{{ $status->label() }}</button>
              @endforeach
              <select class="att-select" name="entries[{{ $student->id }}][status]" tabindex="-1" aria-hidden="true">
                <option value="" @selected($current === '')>Có mặt</option>
                @foreach ($statuses as $status)
                  <option value="{{ $status->value }}" @selected($current === $status->value)>{{ $status->label() }}</option>
                @endforeach
              </select>
            </div>
            <input class="form-control form-control-sm att-note" type="text" name="entries[{{ $student->id }}][note]" maxlength="{{ config('attendance.note_max_length', 255) }}"
                   value="{{ $note }}" placeholder="Ghi chú (không bắt buộc)" aria-label="Ghi chú của {{ $student->full_name }}">
          @else
            <div class="att-status"><span class="att-pill att-pill--{{ $row['status']?->value ?? 'ok' }}">{{ $row['status']?->label() ?? 'Có mặt' }}</span></div>
            <div class="att-note-ro">{{ $row['note'] ?? '' }}</div>
          @endif
          @if ($absent !== 0 || $c['late'] !== 0)
          <div class="att-term">
            Cả học kỳ: Vắng {{ $absent }} buổi (có phép {{ $c['excused'] }}, không phép {{ $c['unexcused'] }}) · muộn {{ $c['late'] }} lần
          </div>
          @endif
        </article>
      @endforeach
    </div>

    @if ($editable)
        <div class="cmt-savebar">
          <span class="cmt-savebar-hint">Mẹo: nhấn <kbd>Ctrl</kbd>+<kbd>S</kbd> để lưu nhanh</span>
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
@push('scripts')
<script src="{{ asset('js/teacher-attendance.js') }}" defer></script>
@endpush
@endsection
