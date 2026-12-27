@extends('layouts.student')

@section('title', 'Chuyên cần')

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-pages.css') }}">@endpush
@php
    $url = fn (int $semesterId, ?string $value): string => route('student.attendance', array_filter([
        'student' => $student, 'semester' => $semesterId, 'type' => $value,
    ]));
    $toItems = fn (array $rows): array => array_map(fn (array $row): array => [
        'label' => $row['label'],
        'url' => $url($row['semester_id'], $type?->value),
        'active' => $row['active'],
        'available' => true,
    ], $rows);
    $badge = ['excused' => '', 'unexcused' => 'ds-badge--bad', 'late' => 'ds-badge--warn'];
    $sum = fn (array $c): string => 'có phép '.$c['excused'].' · không phép '.$c['unexcused'].' · muộn '.$c['late'];
@endphp

<div class="head">
  <div>
    <h1>Chuyên cần</h1>
    <p class="muted">Do giáo viên điểm danh @if ($page['semester']) · {{ $page['semester']['label'] }} @endif</p>
  </div>
  @if ($page['years'] !== [])
    <div class="filters filters--row">
      @include('student.partials.filter-dropdown', ['title' => 'Năm học', 'items' => $toItems($page['years'])])
      @include('student.partials.filter-dropdown', ['title' => 'Học kỳ', 'items' => $toItems($page['terms'])])
    </div>
  @endif
</div>

@if ($page['total'] === 0)
  <section class="ds-card tt-empty" aria-labelledby="h-empty">
    <svg class="i" aria-hidden="true"><use href="#check"/></svg>
    <h2 id="h-empty">{{ $page['semester'] ? 'Chưa ghi nhận buổi nghỉ hay đi muộn nào' : 'Chưa có dữ liệu' }}</h2>
  </section>
@else
  <section class="ds-card at-block" aria-labelledby="h-months">
    <h2 id="h-months">Tổng theo tháng</h2>
    <p class="muted">Theo ngày do giáo viên chủ nhiệm điểm danh (tính theo buổi), theo tiết do giáo viên bộ môn điểm danh. Hai loại không cộng gộp.</p>
    <ul class="at-months">
      @foreach ($page['months'] as $month)
        <li>
          <b>{{ $month['label'] }}</b>
          <span><small>Theo ngày</small> {{ $sum($month['days']) }}</span>
          <span><small>Theo tiết</small> {{ $sum($month['periods']) }}</span>
        </li>
      @endforeach
    </ul>
  </section>

  <section class="ds-card at-block" aria-labelledby="h-list">
    <h2 id="h-list">Chi tiết</h2>
    <nav class="at-types" aria-label="Lọc theo loại">
      <a class="ds-btn ds-btn--sm {{ $type === null ? 'ds-btn--primary' : 'ds-btn--soft' }}" href="{{ $url($page['semester']['id'], null) }}" @if ($type === null) aria-current="true" @endif>Tất cả</a>
      @foreach (\App\Enums\AttendanceStatus::cases() as $case)
        <a class="ds-btn ds-btn--sm {{ $type === $case ? 'ds-btn--primary' : 'ds-btn--soft' }}" href="{{ $url($page['semester']['id'], $case->value) }}" @if ($type === $case) aria-current="true" @endif>{{ $case->label() }}</a>
      @endforeach
    </nav>
    @if ($page['entries'] === [])
      <p class="muted">Không có lần nào thuộc loại này.</p>
    @else
      <ul class="at-list">
        @foreach ($page['entries'] as $entry)
          <li>
            <div class="at-row"><b>{{ $entry['date'] }} · {{ $entry['where'] }}</b><span class="ds-badge {{ $badge[$entry['status']->value] }}">{{ $entry['status']->label() }}</span></div>
            @if ($entry['note'])<small class="muted">Ghi chú: {{ $entry['note'] }}</small>@endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif
@push('scripts')
  <script src="{{ asset('js/student-pages.js') }}" defer></script>
@endpush
@endsection
