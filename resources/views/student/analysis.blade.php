@extends('layouts.student')

@section('title', 'Phân tích')

@section('content')
@php
    $link = fn (int $semesterId): string => route('student.analysis', ['student' => $student, 'semester' => $semesterId]);
    $alertClass = ['red' => 'ds-alert--bad', 'amber' => 'ds-alert--warn', 'blue' => ''];
    $badgeClass = ['red' => 'ds-badge--bad', 'amber' => 'ds-badge--warn', 'blue' => ''];
    $icon = ['red' => 'warn', 'amber' => 'warn', 'blue' => 'info'];
    $alerts = $d['alerts'];
    $groups = [];
    foreach ($alerts as $alert) {
        $groups[$alert['label']] ??= ['n' => 0, 'level' => $alert['level']];
        $groups[$alert['label']]['n']++;
    }
@endphp

<div class="head">
  <div>
    <h1>Phân tích học tập</h1>
    <p class="muted">Những môn cần quan tâm trong học kỳ đang xem</p>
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
    <div class="filters">
      <nav aria-label="Chọn năm học">
        @foreach ($d['years'] as $year)
          <a class="btn" href="{{ $link($year['semester_id']) }}" @if ($year['active']) aria-current="true" @endif>{{ $year['label'] }}</a>
        @endforeach
      </nav>
      <nav aria-label="Chọn học kỳ">
        @foreach ($d['terms'] as $term)
          <a class="btn" href="{{ $link($term['semester_id']) }}" @if ($term['active']) aria-current="true" @endif>{{ $term['label'] }}</a>
        @endforeach
      </nav>
    </div>
  @endif
</div>

@if (! $d['has_data'])
  <section class="ds-card" aria-labelledby="h-insights">
    <h2 id="h-insights">Môn cần quan tâm</h2>
    <p class="muted">Chưa có dữ liệu</p>
    <p class="note">Chỉ dựa trên điểm đã công bố. Ngưỡng cảnh báo là giá trị tạm, chờ giáo viên xác nhận.</p>
  </section>
@elseif ($alerts === [])
  <section class="ds-card" aria-labelledby="h-insights">
    <h2 id="h-insights">Môn cần quan tâm</h2>
    <p class="muted">Chưa có môn nào cần quan tâm.</p>
    <p class="note">Chỉ dựa trên điểm đã công bố. Ngưỡng cảnh báo là giá trị tạm, chờ giáo viên xác nhận.</p>
  </section>
@else
  <div class="split">
    <section class="ds-card" aria-labelledby="h-summary">
      <h2 id="h-summary">Tóm tắt</h2>
      <p class="muted">Có {{ count($alerts) }} môn cần quan tâm.</p>
      <div class="badges" style="margin-top:var(--s3)">
        @foreach ($groups as $label => $group)
          <span class="ds-badge {{ $badgeClass[$group['level']] }}"><svg class="i" aria-hidden="true"><use href="#{{ $icon[$group['level']] }}"/></svg>{{ $group['n'] }} môn {{ $label }}</span>
        @endforeach
      </div>
      <p class="note">Chỉ dựa trên điểm đã công bố. Ngưỡng cảnh báo là giá trị tạm, chờ giáo viên xác nhận.</p>
    </section>

    <section class="ds-card" aria-labelledby="h-insights">
      <h2 id="h-insights">Chi tiết từng môn</h2>
      @foreach ($alerts as $alert)
        <div class="ds-alert {{ $alertClass[$alert['level']] }}">
          <svg class="i" aria-hidden="true"><use href="#{{ $icon[$alert['level']] }}"/></svg>
          <div>
            <b>{{ $alert['label'] }}</b>
            <p>{{ $alert['message'] }}</p>
          </div>
        </div>
      @endforeach
    </section>
  </div>
@endif
@endsection