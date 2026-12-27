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
    $tone = fn (float $v): string => $v >= 8 ? 'ok' : ($v >= 6.5 ? 'good' : ($v >= 5 ? 'warn' : 'bad'));
    $levels = ['Chưa đạt', 'Đạt', 'Khá', 'Tốt'];
    $result = $page['result'];
@endphp
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-results.css') }}">@endpush

<div class="rx">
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
  <section class="rx-hero" aria-label="Xếp loại học kỳ">
    @if ($result['overall'] !== null)
      <div class="rx-ring">
        <svg viewBox="0 0 120 120" aria-hidden="true">
          <circle class="rx-track" cx="60" cy="60" r="52"/>
          <circle class="rx-arc" cx="60" cy="60" r="52" pathLength="100" style="stroke-dashoffset:{{ 100 - min(10, max(0, (float) $result['overall'])) * 10 }}"/>
        </svg>
        <div>
          <strong data-count="{{ $result['overall'] }}">{{ $comma($result['overall']) }}</strong>
          <span>ĐTB các môn{{ $result['provisional'] ? ' (tạm tính)' : '' }}</span>
        </div>
      </div>
    @endif

    <div class="rx-ratings">
      @foreach ([['Kết quả học tập', $result['academic'] ?? 'Chưa đủ môn để xếp loại'], ['Rèn luyện', $result['conduct']['label']]] as [$title, $value])
        <div class="rx-rating">
          <h2>{{ $title }}</h2>
          <p class="rx-value">{{ $value }}</p>
          @php $at = array_search($value, $levels, true); @endphp
          @if ($at !== false)
            <ol class="rx-ladder" aria-hidden="true">
              @foreach ($levels as $i => $level)
                <li @class(['is-fill' => $i <= $at, 'is-now' => $i === $at]) style="--d:{{ $i }}"><span>{{ $level }}</span></li>
              @endforeach
            </ol>
          @endif
          @if ($loop->last)
            @if ($result['conduct_year'])
              <p class="rx-sub">Cả năm {{ $result['conduct_year']['year_name'] }}: <b>{{ $result['conduct_year']['label'] }}</b></p>
            @endif
            @if ($result['conduct']['note'])
              <p class="rx-sub rs-text">{{ $result['conduct']['note'] }}</p>
            @endif
          @endif
        </div>
      @endforeach
    </div>
  </section>

  <section class="ds-card rx-letter" aria-labelledby="h-homeroom">
    <h2 id="h-homeroom">Nhận xét của giáo viên chủ nhiệm</h2>
    @if ($result['homeroom_comment'])
      <blockquote class="rs-text">{{ $result['homeroom_comment'] }}</blockquote>
    @else
      <p class="muted">Chưa có nhận xét.</p>
    @endif
  </section>

  <section aria-labelledby="h-subjects">
    <div class="rx-bar">
      <h2 id="h-subjects">Nhận xét theo môn</h2>
      @if ($result['subjects'] !== [])
        <div class="rx-tools" data-rx-tools hidden>
          <div class="rx-chips" role="group" aria-label="Lọc môn">
            <button type="button" data-filter="all" aria-pressed="true">Tất cả</button>
            <button type="button" data-filter="comment" aria-pressed="false">Có nhận xét</button>
            <button type="button" data-filter="low" aria-pressed="false" title="Điểm trung bình dưới 6,5 hoặc chưa đạt">Cần cố gắng</button>
          </div>
          <input type="search" class="ds-input rx-search" data-rx-search placeholder="Tìm môn hoặc giáo viên" aria-label="Tìm môn hoặc giáo viên">
        </div>
      @endif
    </div>

    @if ($result['subjects'] === [])
      <div class="ds-card"><p class="muted">Chưa có dữ liệu</p></div>
    @else
      <ul class="rx-grid">
        @foreach ($result['subjects'] as $subject)
          @php
              $avg = $subject['outcome'] || $subject['average'] === null ? null : (float) $subject['average'];
              $t = $subject['failed'] ? 'bad' : ($avg === null ? 'good' : $tone($avg));
          @endphp
          <li class="ds-card rx-card rx-{{ $t }}" data-comment="{{ $subject['comment'] ? 1 : 0 }}" data-low="{{ $subject['failed'] || ($avg !== null && $avg < 6.5) ? 1 : 0 }}" data-find="{{ $subject['name'] }} {{ $subject['writer'] }}">
            <div class="rx-top">
              <h3>{{ $subject['name'] }}</h3>
              @if ($subject['outcome'])
                <span class="rx-score rx-score--text">{{ $subject['outcome'] }}</span>
              @elseif ($avg !== null)
                <span class="rx-score"><small>ĐTB</small> {{ $comma($subject['average']) }}</span>
              @endif
            </div>
            @if ($avg !== null)
              <div class="rx-meter" aria-hidden="true"><i style="width:{{ min(100, max(0, $avg * 10)) }}%"></i></div>
              @if ($subject['provisional'])<p class="rx-prov">Điểm tạm tính</p>@endif
            @endif
            @if ($subject['comment'])
              <p class="rx-comment rs-text">{{ $subject['comment'] }}</p>
              @if ($subject['writer'])<p class="rx-by">GV: {{ $subject['writer'] }}</p>@endif
            @else
              <p class="muted rx-none">Chưa có nhận xét.</p>
            @endif
          </li>
        @endforeach
      </ul>
      <p class="rx-nomatch muted" data-rx-nomatch hidden role="status">Không có môn nào khớp. Bấm “Tất cả” hoặc xóa ô tìm kiếm.</p>
    @endif
  </section>
@endif

<p class="note">ĐTB chỉ tính từ điểm đã công bố. Xếp loại học tập do hệ thống tính từ các điểm này.</p>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/student-results.js') }}"></script>
@endpush
