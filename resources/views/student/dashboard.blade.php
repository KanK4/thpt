@extends('layouts.student')

@section('title', 'Tổng quan')

@section('content')
@php
    $f = fn ($n) => number_format($n, 1, ',', ''); // 8.1 -> 8,1
    $trend = $d['trend'];
    $goal = $d['goal'];
    $combo = $d['combo'];
@endphp

<div class="head">
  <div><h1>Tổng quan</h1><p class="muted">Theo dõi tình hình học tập của bạn · {{ $d['date'] }}</p></div>
  <div class="filters" role="group" aria-label="Chọn kỳ xem">
    @foreach ($d['filters'] as $key => $filter)
      <div class="dd" data-dd="{{ $key }}">
        <span class="dl" id="l-{{ $key }}">{{ $filter['label'] }}</span>
        <button type="button" class="dd-btn" role="combobox" aria-haspopup="listbox" aria-expanded="false" aria-controls="m-{{ $key }}" aria-labelledby="l-{{ $key }}"><span>{{ $filter['options'][0] }}</span><svg class="i chev" aria-hidden="true"><use href="#chev"/></svg></button>
        <ul class="dd-menu" id="m-{{ $key }}" role="listbox" aria-labelledby="l-{{ $key }}">
          @foreach ($filter['options'] as $i => $opt)
            <li role="option" aria-selected="{{ $i === 0 ? 'true' : 'false' }}">{{ $opt }}</li>
          @endforeach
        </ul>
      </div>
    @endforeach
  </div>
</div>

<div class="grid">
  <section class="full kpis" aria-label="Chỉ số chính">
    @foreach ($d['kpis'] as $k)
      <article class="card kpi">
        <span class="tile {{ $k['tile'] }}" aria-hidden="true"><svg class="i"><use href="#{{ $k['icon'] }}"/></svg></span>
        <div>
          <p class="l">{{ $k['label'] }}</p>
          <p class="v">{{ $f($k['value']) }}</p>
          <span class="d {{ $k['dir'] === 'up' ? 'up' : 'dn' }}"><svg class="i" @if ($k['dir'] === 'down') style="transform:rotate(180deg)" @endif aria-hidden="true"><use href="#arr"/></svg>{{ $k['note'] }}</span>
        </div>
      </article>
    @endforeach
  </section>

  <section class="card wide" aria-labelledby="h-trend">
    <div class="row">
      <div><h2 id="h-trend">Xu hướng học tập</h2><p class="muted">Điểm trung bình qua các học kỳ</p></div>
      <ul class="lg" aria-label="Chú giải"><li><i class="sw"></i>ĐTB</li><li><i class="sw dash"></i>Mục tiêu {{ $f($trend['goal']) }}</li></ul>
    </div>
    <div class="chart"><canvas id="trend" role="img" aria-label="Biểu đồ đường ĐTB qua {{ count($trend['values']) }} học kỳ: {{ implode('; ', array_map($f, $trend['values'])) }}. Mục tiêu {{ $f($trend['goal']) }}."></canvas></div>
    <p class="note">* Học kỳ hiện tại là điểm tạm tính.</p>
    <table class="sr">
      <caption>Dữ liệu biểu đồ</caption>
      <thead><tr><th>Học kỳ</th><th>ĐTB</th></tr></thead>
      <tbody>
        @foreach ($trend['labels'] as $i => $label)
          <tr><td>{{ implode(' ', $label) }}</td><td>{{ $f($trend['values'][$i]) }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </section>

  <section class="card" aria-labelledby="h-today">
    <div class="row"><h2 id="h-today">Lịch học hôm nay</h2><a class="btn" href="#">Xem đầy đủ<svg class="i" aria-hidden="true"><use href="#go"/></svg></a></div>
    <ol class="list">
      @foreach ($d['lessons'] as [$period, $subject, $room])
        <li><a class="lesson" href="#"><span class="chip">{{ $period }}</span><div><b>{{ $subject }}</b><small>{{ $room }}</small></div><svg class="i go" aria-hidden="true"><use href="#go"/></svg></a></li>
      @endforeach
    </ol>
  </section>

  <section class="card eq" aria-labelledby="h-alert">
    <h2 id="h-alert">Cần quan tâm</h2>
    @foreach ($d['alerts'] as $a)
      <div class="alert a-{{ $a['type'] }}"><svg class="i" aria-hidden="true"><use href="#{{ $a['icon'] }}"/></svg><div><b>{{ $a['title'] }}</b><p>{{ $a['text'] }}</p><a class="more" href="#" aria-label="{{ $a['aria'] }}">Xem chi tiết<svg class="i" aria-hidden="true"><use href="#go"/></svg></a></div></div>
    @endforeach
  </section>

  <section class="card eq" aria-labelledby="h-goal">
    <div class="grp">
      <h2 id="h-goal">Mục tiêu học kỳ</h2>
      <p class="muted"><span class="big" style="color:var(--text)">{{ $f($goal['current']) }}</span> / {{ $f($goal['target']) }} điểm mục tiêu</p>
      <div class="bar" role="progressbar" aria-label="Tiến độ đến mục tiêu ĐTB" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $goal['percent'] }}"><span data-w="{{ $goal['percent'] }}%"></span></div>
      <p class="muted" style="font-size:.875rem">Đã đạt {{ $goal['percent'] }}% mục tiêu</p>
    </div>
    <p class="note">Còn thiếu {{ $f($goal['missing']) }} điểm để đạt mục tiêu.</p>
  </section>

  <section class="card eq" aria-labelledby="h-combo">
    <div class="th">
      <h2 id="h-combo">Điểm tổ hợp tham khảo</h2>
      <button type="button" class="tip" aria-label="Giải thích điểm tổ hợp" aria-describedby="tip-combo">?</button>
      <div class="tipb" id="tip-combo" role="tooltip">Điểm tổ hợp là tổng điểm trung bình của 3 môn trong tổ hợp {{ $combo['code'] }} ({{ implode(', ', array_column($combo['parts'], 0)) }}). Chỉ để tham khảo, không dùng để xét tuyển chính thức.</div>
    </div>
    <p class="muted"><span class="big" style="color:var(--text)">{{ $f($combo['total']) }}</span> / {{ $combo['max'] }} · {{ $combo['code'] }}</p>
    <ul class="parts" aria-label="Điểm thành phần của tổ hợp {{ $combo['code'] }}">
      @foreach ($combo['parts'] as [$name, $score])
        <li data-score="{{ $score }}"><span>{{ $name }}</span><div class="mini" aria-hidden="true"><i style="width:{{ $score * 10 }}%"></i></div><b>{{ $f($score) }}</b></li>
      @endforeach
    </ul>
  </section>
</div>
@endsection

@push('scripts')
<script>
  window.DASH = @json(['trend' => $trend, 'goodScore' => $d['good_score']]);
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/student-dashboard.js') }}"></script>
@endpush
