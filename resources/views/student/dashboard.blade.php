@extends('layouts.student')

@section('title', 'Tổng quan')

@section('content')
@php
    $vn = fn (?string $n): string => $n === null ? '—' : str_replace('.', ',', $n); // "8.1" -> "8,1"
    $trend = $d['trend'];
    $hasTrend = $trend['values'] !== [];
    $link = fn (int $semesterId): string => route('student.dashboard', ['student' => $student, 'semester' => $semesterId]);
    $alertClass = ['red' => 'ds-alert--bad', 'amber' => 'ds-alert--warn', 'blue' => ''];
    $alertIcon = ['red' => 'warn', 'amber' => 'warn', 'blue' => 'info'];
@endphp

<div class="head">
  <div>
    <h1>Tổng quan</h1>
    <p class="muted">Theo dõi tình hình học tập của bạn · {{ $d['date'] }}</p>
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

<div class="grid">
  <section class="full kpis" aria-label="Chỉ số chính">
    @foreach ($d['kpis'] as $k)
      <article class="ds-card kpi">
        <span class="tile {{ $k['tile'] }}" aria-hidden="true"><svg class="i"><use href="#{{ $k['icon'] }}"/></svg></span>
        <div>
          <p class="l">{{ $k['label'] }}</p>
          <p class="v">{{ $vn($k['value']) }}</p>
          <span class="d {{ $k['dir'] === 'up' ? 'up' : ($k['dir'] === 'down' ? 'dn' : '') }}">@if ($k['dir'])<svg class="i" @if ($k['dir'] === 'down') style="transform:rotate(180deg)" @endif aria-hidden="true"><use href="#arr"/></svg>@endif{{ $k['note'] }}</span>
        </div>
      </article>
    @endforeach
  </section>

  <section class="ds-card wide" aria-labelledby="h-trend">
    <div class="row">
      <div><h2 id="h-trend">Xu hướng học tập</h2><p class="muted">Điểm trung bình qua các học kỳ</p></div>
      @if ($hasTrend)
        <ul class="lg" aria-label="Chú giải"><li><i class="sw"></i>ĐTB</li>@if ($trend['goal'] !== null)<li><i class="sw dash"></i>Mục tiêu</li>@endif</ul>
      @endif
    </div>
    @if ($hasTrend)
      <div class="chart"><canvas id="trend" role="img" aria-label="Biểu đồ đường ĐTB qua {{ count($trend['values']) }} học kỳ: {{ implode('; ', array_map(fn ($v) => $vn(number_format($v, 1, '.', '')), $trend['values'])) }}."></canvas></div>
      @if ($trend['has_provisional'])
        <p class="note">* Học kỳ chưa đủ điểm là điểm tạm tính.</p>
      @endif
      <table class="sr">
        <caption>Dữ liệu biểu đồ</caption>
        <thead><tr><th>Học kỳ</th><th>ĐTB</th></tr></thead>
        <tbody>
          @foreach ($trend['labels'] as $i => $label)
            <tr><td>{{ trim(implode(' ', $label)) }}</td><td>{{ $vn(number_format($trend['values'][$i], 1, '.', '')) }}</td></tr>
          @endforeach
        </tbody>
      </table>
    @else
      <p class="muted">Chưa có dữ liệu</p>
    @endif
  </section>

  <section class="ds-card" aria-labelledby="h-today">
    <div class="row">
      <h2 id="h-today">Lịch học hôm nay</h2>
      <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('student.timetable', $student) }}">Xem cả tuần<svg class="i" aria-hidden="true"><use href="#go"/></svg></a>
    </div>
    @if ($d['today'] === [])
      <p class="muted">Hôm nay không có tiết học.</p>
    @else
      <ul class="list">
        @foreach ($d['today'] as $lesson)
          <li>
            <div class="row">
              <b>{{ $lesson['subject'] }}</b>
              <div class="badges">
                <span class="ds-badge">Tiết {{ $lesson['period'] }} · {{ $lesson['start'] }}–{{ $lesson['end'] }}</span>
                @if ($lesson['status_label'])
                  <span class="ds-badge {{ $lesson['status'] === 'cancelled' ? 'ds-badge--bad' : 'ds-badge--warn' }}">{{ $lesson['status_label'] }}</span>
                @endif
              </div>
            </div>
            <small>{{ $lesson['teacher'] }}@if ($lesson['room']) · Phòng {{ $lesson['room'] }}@endif</small>
            @if ($lesson['note'])
              <small>{{ $lesson['note'] }}</small>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="ds-card eq" aria-labelledby="h-alert">
    <h2 id="h-alert">Cần quan tâm</h2>
    @if (! $d['has_data'])
      <p class="muted">Chưa có dữ liệu</p>
    @elseif ($d['alerts'] === [])
      <p class="muted">Chưa có môn nào cần quan tâm.</p>
    @else
      @foreach ($d['alerts'] as $alert)
        <div class="ds-alert {{ $alertClass[$alert['level']] }}">
          <svg class="i" aria-hidden="true"><use href="#{{ $alertIcon[$alert['level']] }}"/></svg>
          <div>
            <b>{{ $alert['label'] }}</b>
            <p>{{ $alert['message'] }}</p>
          </div>
        </div>
      @endforeach
    @endif
  </section>

  <section class="ds-card eq" aria-labelledby="h-goal">
    <h2 id="h-goal">Mục tiêu học kỳ</h2>
    @if (! $d['has_data'])
      <p class="muted">Chưa có dữ liệu</p>
    @elseif ($d['goals'] === [])
      <p class="muted">Bạn chưa đặt mục tiêu cho học kỳ này.</p>
    @else
      <ul class="list">
        @foreach ($d['goals'] as $g)
          <li>
            <div class="row"><b>{{ $g['label'] }}</b><span class="ds-badge">{{ $vn($g['current']) }} / {{ $vn($g['target']) }}</span></div>
            <div class="ds-progress" role="progressbar" aria-label="Tiến độ mục tiêu {{ $g['label'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $g['percent'] }}"><span style="width:{{ $g['percent'] }}%"></span></div>
            <small>
              @if ($g['reached'])
                Đã đạt mục tiêu
              @elseif ($g['current'] === null)
                Chưa có điểm đã công bố
              @else
                Còn thiếu {{ $g['remaining'] }} điểm
              @endif
              @if ($g['provisional']) · tạm tính @endif
            </small>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="ds-card eq" aria-labelledby="h-combo">
    <h2 id="h-combo">Điểm tổ hợp tham khảo</h2>
    @if ($d['combinations'] === [])
      <p class="muted">Bạn chưa chọn tổ hợp nào.</p>
    @else
      @foreach ($d['combinations'] as $c)
        <div class="grp">
          <p class="muted">{{ $c['code'] }} · {{ $c['name'] }} · {{ $c['source_label'] }}</p>
          @if ($c['total'] !== null)
            <p class="big">{{ $vn($c['total']) }} / {{ $vn($c['max']) }}</p>
          @else
            <p class="big">Chưa đủ điểm</p>
          @endif
          @if ($c['parts'] !== [])
            <ul class="parts">
              @foreach ($c['parts'] as $p)
                <li data-score="{{ $p['average'] }}"><span>{{ $p['name'] }}</span><span class="mini"><i style="width:{{ (int) str_replace('.', '', $p['average']) }}%"></i></span><b>{{ $vn($p['average']) }}</b></li>
              @endforeach
            </ul>
          @endif
          @if ($c['missing'] !== [])
            <p class="note">Thiếu điểm: {{ implode(', ', $c['missing']) }}.</p>
          @endif
          <p class="note">
            @if ($c['provisional']) Có môn dùng điểm tạm tính. @endif
            Điểm tổ hợp chỉ để tham khảo, không phải điểm xét tuyển.
          </p>
        </div>
      @endforeach
    @endif
  </section>
</div>
@endsection

@push('scripts')
@if ($hasTrend)
<script>
  window.DASH = @json(['trend' => $trend]);
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/student-dashboard.js') }}"></script>
@endif
@endpush