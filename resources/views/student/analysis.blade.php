@extends('layouts.student')

@section('title', 'Phân tích')

@section('content')
@php
    $link = fn (int $semesterId): string => route('student.analysis', ['student' => $student, 'semester' => $semesterId]);
    $classes = ['red' => 'a-bad', 'amber' => 'a-warn', 'blue' => 'a-goal'];
    $alerts = $d['alerts'];
    $counts = array_count_values(array_column($alerts, 'label'));
    $summary = implode(', ', array_map(fn (string $label, int $n): string => "{$n} môn {$label}", array_keys($counts), $counts));
@endphp

<div class="head">
  <div>
    <h1>Phân tích học tập</h1>
    <p class="muted">Những môn cần quan tâm trong học kỳ đang xem</p>
    @if ($d['semester'])
      <p class="muted">Đang xem: {{ $d['semester']['label'] }}@if ($d['semester']['provisional']) (có môn tạm tính)@endif</p>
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

<section class="card" aria-labelledby="h-insights">
  <h2 id="h-insights">Môn cần quan tâm</h2>
  @if (! $d['has_data'])
    <p class="muted">Chưa có dữ liệu</p>
  @elseif ($alerts === [])
    <p class="muted">Chưa có môn nào cần quan tâm.</p>
  @else
    <p class="muted">Có {{ count($alerts) }} môn cần quan tâm: {{ $summary }}.</p>
    @foreach ($alerts as $alert)
      <div class="alert {{ $classes[$alert['level']] }}">
        <div>
          <b>{{ $alert['label'] }}</b>
          <p>{{ $alert['message'] }}</p>
        </div>
      </div>
    @endforeach
  @endif
  <p class="note">Chỉ dựa trên điểm đã công bố. Ngưỡng cảnh báo là giá trị tạm, chờ giáo viên xác nhận.</p>
</section>
@endsection