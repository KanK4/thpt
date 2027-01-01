@extends('layouts.admin')

@section('title', 'Chuyên cần và đơn nghỉ')

@section('content')
<link rel="stylesheet" href="{{ asset('css/extras.css') }}">
@php
    $count = fn (string $s) => $rows->filter(fn ($r) => $r->status->value === $s)->count();
    $missing = $classes->count() - $taken->count();
@endphp
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-check"/></svg></span>
    <div>
      <h1>Chuyên cần toàn trường</h1>
      <p>Ngày {{ $date->format('d/m/Y') }}: {{ $taken->count() }}/{{ $classes->count() }} lớp đã điểm danh, {{ $count('excused') }} vắng có phép, {{ $count('unexcused') }} vắng không phép, {{ $count('late') }} đi muộn.</p>
    </div>
  </div>
  <form method="GET" class="adm-banner-actions">
    <input type="hidden" name="don" value="{{ $status?->value ?? 'tat-ca' }}">
    <input type="date" class="form-control w-auto" name="ngay" value="{{ $date->toDateString() }}" aria-label="Chọn ngày">
    <button class="ds-btn ds-btn--soft" type="submit">Xem ngày</button>
  </form>
</div>

<section class="adm-card mb-3">
  <div class="adm-card-head"><h2>Theo lớp</h2><span class="adm-muted small">{{ $missing }} lớp chưa điểm danh</span></div>
  <div class="att-grid">
    @forelse ($classes as $class)
      @php $list = $byClass->get($class->id, collect()); @endphp
      <div class="att-class {{ $taken->has($class->id) ? '' : 'is-missing' }}">
        <h3>{{ $class->name }}
          <span class="ds-badge {{ $taken->has($class->id) ? 'ds-badge--ok' : 'ds-badge--warn' }}">{{ $taken->has($class->id) ? 'Đã điểm danh' : 'Chưa điểm danh' }}</span>
        </h3>
        <p>GVCN: {{ $class->homeroomTeacher?->full_name ?? 'chưa phân công' }}</p>
        @if ($taken->has($class->id))
          <p>{{ $list->isEmpty() ? 'Cả lớp có mặt' : $list->count().' học sinh vắng hoặc muộn' }}</p>
        @endif
      </div>
    @empty
      <p class="mb-0 adm-muted">Năm học hiện tại chưa có lớp.</p>
    @endforelse
  </div>
</section>

<section class="adm-card mb-3">
  <div class="adm-card-head"><h2>Học sinh vắng hoặc đi muộn</h2></div>
  @if ($rows->isEmpty())
    <p class="adm-card-body mb-0 adm-muted">Ngày này chưa ghi nhận học sinh nào.</p>
  @else
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <thead><tr><th scope="col">Lớp</th><th scope="col">Học sinh</th><th scope="col">Trạng thái</th><th scope="col">Ghi chú</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>
              <td data-label="Lớp">{{ $row->schoolClass?->name }}</td>
              <td data-label="Học sinh"><strong>{{ $row->student->full_name }}</strong></td>
              <td data-label="Trạng thái"><span class="ds-badge {{ $row->status->value === 'unexcused' ? 'ds-badge--bad' : 'ds-badge--warn' }}">{{ $row->status->label() }}</span></td>
              <td data-label="Ghi chú">{{ $row->note ?: '—' }}</td>
              <td data-label="Thao tác"><a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('student.attendance', $row->student_id) }}">Xem chuyên cần</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="adm-card mb-3">
  <div class="adm-card-head"><h2>Vắng hoặc đi muộn theo tiết</h2><span class="adm-muted small">Do giáo viên bộ môn điểm danh</span></div>
  @if ($periodRows->isEmpty())
    <p class="adm-card-body mb-0 adm-muted">Ngày này chưa ghi nhận học sinh nào ở các tiết.</p>
  @else
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <thead><tr><th scope="col">Lớp</th><th scope="col">Tiết</th><th scope="col">Học sinh</th><th scope="col">Trạng thái</th><th scope="col">Ghi chú</th></tr></thead>
        <tbody>
          @foreach ($periodRows as $row)
            <tr>
              <td data-label="Lớp">{{ $row->schoolClass?->name }}</td>
              <td data-label="Tiết">Tiết {{ $row->period->number }} · {{ $row->subject->name }}</td>
              <td data-label="Học sinh"><strong>{{ $row->student->full_name }}</strong></td>
              <td data-label="Trạng thái"><span class="ds-badge {{ $row->status->value === 'unexcused' ? 'ds-badge--bad' : 'ds-badge--warn' }}">{{ $row->status->label() }}</span></td>
              <td data-label="Ghi chú">{{ $row->note ?: '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="adm-card" id="don-nghi">
  <div class="adm-card-head">
    <h2>Đơn xin nghỉ <span class="ds-badge">{{ $leaves->total() }}</span></h2>
    <nav class="d-flex flex-wrap gap-2" aria-label="Lọc đơn">
      @foreach (\App\Enums\LeaveStatus::cases() as $case)
        <a class="adm-chip" href="{{ route('admin.attendance.index', ['don' => $case->value, 'ngay' => $date->toDateString()]) }}#don-nghi" @if ($status === $case) aria-pressed="true" aria-current="true" @endif>{{ $case->label() }}</a>
      @endforeach
      <a class="adm-chip" href="{{ route('admin.attendance.index', ['don' => 'tat-ca', 'ngay' => $date->toDateString()]) }}#don-nghi" @if (! $status) aria-pressed="true" aria-current="true" @endif>Tất cả</a>
    </nav>
  </div>
  @if ($leaves->isEmpty())
    <p class="adm-card-body mb-0 adm-muted">Không có đơn nào.</p>
  @else
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <thead><tr><th scope="col">Học sinh</th><th scope="col">Lớp</th><th scope="col">Ngày nghỉ</th><th scope="col">Lý do</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
        <tbody>
          @foreach ($leaves as $leave)
            <tr>
              <td data-label="Học sinh"><strong>{{ $leave->student->full_name }}</strong></td>
              <td data-label="Lớp">{{ $leave->schoolClass?->name }}</td>
              <td data-label="Ngày nghỉ">{{ $leave->period() }}</td>
              <td data-label="Lý do">{{ $leave->reason }}</td>
              <td data-label="Trạng thái"><span class="ds-badge">{{ $leave->status->label() }}</span></td>
              <td data-label="Thao tác"><a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('student.leave', $leave->student_id) }}">Xem hồ sơ</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="adm-card-body pt-2">{{ $leaves->links('pagination::bootstrap-5') }}</div>
  @endif
</section>
@endsection
