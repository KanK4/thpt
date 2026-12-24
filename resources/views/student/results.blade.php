@extends('layouts.student')

@section('title', 'Kết quả và nhận xét')

@section('content')
@php
    $toItems = fn (array $rows): array => array_map(fn (array $row): array => [
        'label' => $row['label'],
        'url' => route('student.results', ['student' => $student, 'semester' => $row['semester_id']]),
        'active' => $row['active'],
        'available' => true,
    ], $rows);
    $comma = fn (?string $value): string => $value === null ? '—' : str_replace('.', ',', $value);
    $result = $page['result'];
@endphp

<div class="head">
  <div>
    <h1>Kết quả và nhận xét</h1>
    @if ($page['semester'])
      <p class="muted">Đang xem: {{ $page['semester']['label'] }}</p>
    @endif
  </div>
  @if ($page['years'] !== [])
    <div class="filters filters--row">
      @include('student.partials.filter-dropdown', ['title' => 'Năm học', 'items' => $toItems($page['years'])])
      @include('student.partials.filter-dropdown', ['title' => 'Học kỳ', 'items' => $toItems($page['terms'])])
    </div>
  @endif
</div>

@if ($result === null)
  <section class="ds-card tt-empty" aria-labelledby="h-empty">
    <svg class="i" aria-hidden="true"><use href="#info"/></svg>
    <h2 id="h-empty">Chưa công bố kết quả</h2>
    <p class="muted">Xếp loại và nhận xét của học kỳ này sẽ hiện sau khi giáo viên chủ nhiệm chốt kết quả rèn luyện.</p>
  </section>
@else
  <section class="rs-kpis" aria-label="Xếp loại học kỳ">
    <div class="ds-card rs-kpi">
      <h2>Kết quả học tập</h2>
      <p class="rs-value">{{ $result['academic'] ?? 'Chưa đủ môn để xếp loại' }}</p>
      @if ($result['overall'] !== null)
        <p class="muted">ĐTB các môn: {{ $comma($result['overall']) }}@if ($result['provisional']) · tạm tính @endif</p>
      @endif
    </div>
    <div class="ds-card rs-kpi">
      <h2>Rèn luyện</h2>
      <p class="rs-value">{{ $result['conduct']['label'] }}</p>
      @if ($result['conduct_year'])
        <p class="muted">Cả năm {{ $result['conduct_year']['year_name'] }}: {{ $result['conduct_year']['label'] }}</p>
      @endif
      @if ($result['conduct']['note'])
        <p class="muted rs-text">{{ $result['conduct']['note'] }}</p>
      @endif
    </div>
  </section>

  <section class="ds-card rs-block" aria-labelledby="h-homeroom">
    <h2 id="h-homeroom">Nhận xét của giáo viên chủ nhiệm</h2>
    @if ($result['homeroom_comment'])
      <p class="rs-text">{{ $result['homeroom_comment'] }}</p>
    @else
      <p class="muted">Chưa có nhận xét.</p>
    @endif
  </section>

  <section class="ds-card rs-block" aria-labelledby="h-subjects">
    <h2 id="h-subjects">Nhận xét theo môn</h2>
    @if ($result['subjects'] === [])
      <p class="muted">Chưa có dữ liệu</p>
    @else
      <ul class="rs-list">
        @foreach ($result['subjects'] as $subject)
          <li>
            <div class="rs-row">
              <b>{{ $subject['name'] }}</b>
              @if ($subject['outcome'])
                <span class="ds-badge {{ $subject['failed'] ? 'ds-badge--bad' : '' }}">{{ $subject['outcome'] }}</span>
              @elseif ($subject['average'] !== null)
                <span class="ds-badge">ĐTB {{ $comma($subject['average']) }}@if ($subject['provisional']) · tạm tính @endif</span>
              @endif
            </div>
            @if ($subject['comment'])
              <p class="rs-text">{{ $subject['comment'] }}</p>
              @if ($subject['writer'])<p class="muted rs-by">GV: {{ $subject['writer'] }}</p>@endif
            @else
              <p class="muted">Chưa có nhận xét.</p>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif

<p class="note">ĐTB chỉ tính từ điểm đã công bố. Xếp loại học tập do hệ thống tính từ các điểm này.</p>
@endsection
