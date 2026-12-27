@extends('layouts.student')

@section('title', 'Phân tích')

@section('content')
@php
    $link = fn (int $semesterId): string => route('student.analysis', ['student' => $student, 'semester' => $semesterId]);
    $badgeClass = ['red' => 'ds-badge--bad', 'amber' => 'ds-badge--warn', 'blue' => ''];
    $icon = ['red' => 'warn', 'amber' => 'warn', 'blue' => 'info'];
    $alerts = $d['alerts'];
    $groups = [];
    foreach ($alerts as $alert) {
        $groups[$alert['label']] ??= ['n' => 0, 'level' => $alert['level']];
        $groups[$alert['label']]['n']++;
    }

    // Năm học/học kỳ: dòng không có semester_id hoặc available = false hiện xám, không bấm được.
    $toItems = fn (array $rows): array => array_map(function ($row) use ($link) {
        $available = ($row['available'] ?? true) && ! empty($row['semester_id']);

        return [
            'label' => $row['label'],
            'url' => $available ? $link($row['semester_id']) : null,
            'active' => (bool) $row['active'],
            'available' => $available,
        ];
    }, $rows);

    $scoresBase = $d['semester']
        ? route('student.scores', ['student' => $student, 'semester' => $d['semester']['id']])
        : null;
@endphp

{{-- ĐÃ SỬA CẤU TRÚC: bọc cả trang trong .pt, thêm CSS/JS riêng cho trang này. --}}
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-analysis.css') }}">@endpush
<script src="{{ asset('js/student-analysis.js') }}" defer></script>
<div class="pt">
<div class="head">
  <div>
    <h1>Phân tích học tập</h1>
    <p class="muted">Môn mạnh, môn yếu, xu hướng và những môn cần quan tâm</p>
    @if ($d['semester'])
      <p class="muted">
        Đang xem: {{ $d['semester']['label'] }}
        @if ($d['semester']['provisional'])
          <span class="ds-badge ds-badge--warn"><svg class="i" aria-hidden="true"><use href="#info"/></svg>Có môn tạm tính</span>
        @endif
      </p>
    @endif
  </div>
  @if ($d['years'] !== [])
    <div class="filters filters--row">
      @include('student.partials.filter-dropdown', ['title' => 'Năm học', 'items' => $toItems($d['years'])])
      @include('student.partials.filter-dropdown', ['title' => 'Học kỳ', 'items' => $toItems($d['terms'])])
    </div>
  @endif
</div>

@if ($d['has_data'] && auth()->user()->hasRole(\App\Enums\Role::Student, \App\Enums\Role::Guardian))
  @include('student.partials.ai-plan')
@endif

@if (! $d['has_data'])
  <section class="ds-card tt-empty" aria-labelledby="h-insights">
    <svg class="i" aria-hidden="true"><use href="#chart"/></svg>
    <h2 id="h-insights">Môn cần quan tâm</h2>
    <p class="muted">Chưa có dữ liệu</p>
  </section>
@elseif ($alerts === [])
  <section class="ds-card tt-empty" aria-labelledby="h-insights">
    <svg class="i" aria-hidden="true"><use href="#trophy"/></svg>
    <h2 id="h-insights">Môn cần quan tâm</h2>
    <p class="muted">Chưa có môn nào cần quan tâm.</p>
  </section>
@else
  <section class="ds-card an-sum" aria-labelledby="h-summary">
    <span class="an-count" aria-hidden="true">{{ count($alerts) }}</span>
    <div class="an-sum-text">
      <h2 id="h-summary">Tóm tắt</h2>
      <p class="muted">Có {{ count($alerts) }} môn cần quan tâm.</p>
      <div class="badges">
        @foreach ($groups as $label => $group)
          <span class="ds-badge {{ $badgeClass[$group['level']] }}"><svg class="i" aria-hidden="true"><use href="#{{ $icon[$group['level']] }}"/></svg>{{ $group['n'] }} môn · {{ mb_strtolower($label) }}</span>
        @endforeach
      </div>
    </div>
  </section>

  <section aria-labelledby="h-insights">
    <h2 id="h-insights" class="sr">Chi tiết từng môn</h2>
    <div class="an-grid">
      @foreach ($alerts as $alert)
        <article class="ds-card an-card">
          <div class="an-card-top">
            <span class="note-ic note-ic--{{ $alert['level'] }}"><svg class="i" aria-hidden="true"><use href="#{{ $icon[$alert['level']] }}"/></svg></span>
            <span class="ds-badge {{ $badgeClass[$alert['level']] }}">{{ $alert['label'] }}</span>
          </div>
          <p>{{ $alert['message'] }}</p>
          @if ($scoresBase)
            <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ $scoresBase }}@if ($alert['subject_id'])#mon-{{ $alert['subject_id'] }}@endif">Xem bảng điểm<svg class="i" aria-hidden="true"><use href="#go"/></svg></a>
          @endif
        </article>
      @endforeach
    </div>
  </section>
@endif

@include('student.partials.subject-charts')

<p class="note">Chỉ dựa trên điểm đã công bố. Ngưỡng cảnh báo là giá trị tạm, chờ giáo viên xác nhận.</p>
</div>
@endsection