@extends('layouts.student')

@section('title', 'Tổng quan')

@section('content')
@php
    $vn = fn (?string $n): string => $n === null ? '—' : str_replace('.', ',', $n); // "8.1" -> "8,1"
    $trend = $d['trend'];
    $hasTrend = $trend['values'] !== [];
    $link = fn (int $semesterId): string => route('student.dashboard', ['student' => $student, 'semester' => $semesterId]);
    $alertIcon = ['red' => 'warn', 'amber' => 'warn', 'blue' => 'info'];
    $badgeClass = ['red' => 'ds-badge--bad', 'amber' => 'ds-badge--warn', 'blue' => ''];
    $anyProvisional = collect($d['kpis'])->contains(fn ($k) => $k['provisional']);

    // Năm học/học kỳ: dòng có 'available' => false (hoặc không có semester_id) hiện xám, không bấm được.
    $toItems = fn (array $rows): array => array_map(function ($row) use ($link) {
        $available = ($row['available'] ?? true) && ! empty($row['semester_id']);

        return [
            'label' => $row['label'],
            'url' => $available ? $link($row['semester_id']) : null,
            'active' => (bool) $row['active'],
            'available' => $available,
        ];
    }, $rows);
@endphp

@php
    // Bản giao diện mới: chỉ số đầu tiên (ĐTB) đưa lên vòng điểm ở banner, các chỉ số còn lại nằm thành thẻ bên dưới.
    $main = $d['kpis'][0] ?? null;
    $rest = array_slice($d['kpis'], 1);
    $nameParts = preg_split('/\s+/u', trim($d['student']['name']));
    $isOwner = auth()->user()->hasRole(\App\Enums\Role::Student);
@endphp
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}">@endpush
<div class="dx">
<div class="head hero">
  <div class="hero-text">
    <h1 @if ($isOwner) data-greet="{{ end($nameParts) }}" @endif>{{ $isOwner ? 'Chào '.end($nameParts) : 'Kết quả của '.$d['student']['name'] }}</h1>
    <p>Theo dõi tình hình học tập của {{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'con' : (auth()->user()->hasRole(\App\Enums\Role::Admin) ? 'học sinh' : 'bạn') }} · {{ $d['date'] }}</p>
    @if ($d['semester'])
      <p>
        Đang xem: {{ $d['semester']['label'] }}
        @if ($d['semester']['provisional'])
          <span class="ds-badge ds-badge--warn"><svg class="i" aria-hidden="true"><use href="#info"/></svg>Có môn tạm tính</span>
        @endif
      </p>
    @endif
    <p class="hero-next" data-next hidden></p>
  </div>
  <p class="hero-clock"><span class="sr">Bây giờ là </span><b data-clock>{{ now('Asia/Ho_Chi_Minh')->format('H:i') }}</b><small>Giờ Việt Nam</small></p>
  @if ($main)
    @php
        // Thước điểm: đặt ĐTB, môn cao nhất, môn thấp nhất và mục tiêu trên cùng một thang để so bằng mắt.
        $num = fn ($v): ?float => $v === null ? null : (float) $v;
        $marks = array_filter(['main' => $num($main['value']), 'high' => $num($rest[0]['value'] ?? null), 'low' => $num($rest[1]['value'] ?? null)], fn ($v) => $v !== null);
        $goal = $num($trend['goal']);
        $from = $marks === [] ? 0 : max(0, (int) floor(min([...array_values($marks), $goal ?? 10])) - 1);
        $pos = fn (float $v): float => round(max(0, min(100, ($v - $from) / (10 - $from) * 100)), 2);
    @endphp
    <div class="hero-score">
      <p class="hero-label">{{ $main['label'] }}@if ($main['provisional']) *<span class="sr"> (tạm tính)</span>@endif</p>
      <p class="hero-big" data-count>{{ $vn($main['value']) }}</p>
      <p class="hero-change">{{ $main['change'] }}</p>
    </div>
    <div class="ruler" aria-hidden="true">
      <div class="ruler-track">
        @if ($goal !== null)<span class="ruler-goal" style="left:{{ $pos($goal) }}%"><small>Mục tiêu {{ $vn(number_format($goal, 1, '.', '')) }}</small></span>@endif
        @foreach ($marks as $kind => $v)<span class="ruler-dot ruler-dot--{{ $kind }}" style="left:{{ $pos($v) }}%"></span>@endforeach
      </div>
      <div class="ruler-scale">@for ($n = $from; $n <= 10; $n++)<span>{{ $n }}</span>@endfor</div>
    </div>
  @endif
  @if ($rest !== [])
    <ul class="hero-kpis" aria-label="Chỉ số chính">
      @foreach ($rest as $k)
        <li>
          <span class="hk-label"><i class="dot dot--{{ $loop->first ? 'high' : 'low' }}" aria-hidden="true"></i>{{ $k['label'] }}@if ($k['subject']) · {{ $k['subject'] }}@endif</span>
          <b data-count>{{ $vn($k['value']) }}@if ($k['provisional'])<span aria-hidden="true">*</span><span class="sr"> (tạm tính)</span>@endif</b>
          <small>{{ $k['change'] }}</small>
        </li>
      @endforeach
    </ul>
  @endif
  @if ($d['years'] !== [])
    <div class="filters">
      @include('student.partials.filter-dropdown', ['title' => 'Năm học', 'items' => $toItems($d['years'])])
      @include('student.partials.filter-dropdown', ['title' => 'Học kỳ', 'items' => $toItems($d['terms'])])
    </div>
  @endif
</div>

<div class="grid dash">
  @include('student.partials.homeroom-contact')
  <section class="ds-card wide eq" aria-labelledby="h-trend">
    <div class="row">
      <div><h2 id="h-trend">Xu hướng học tập</h2><p class="muted">Điểm trung bình qua các học kỳ</p></div>
      @if ($hasTrend)
        <ul class="lg" aria-label="Chú giải"><li><i class="sw"></i>ĐTB</li>@if ($trend['goal'] !== null)<li><i class="sw dash"></i>Mục tiêu</li>@endif</ul>
      @endif
    </div>
    @if ($hasTrend)
      <div class="chart" id="trend" role="img" aria-label="Biểu đồ đường ĐTB qua {{ count($trend['values']) }} học kỳ: {{ implode('; ', array_map(fn ($v) => $vn(number_format($v, 1, '.', '')), $trend['values'])) }}."></div>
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

  <div class="col side-col today-col">
  <section class="ds-card today-card" aria-labelledby="h-today">
    <div class="row">
      <h2 id="h-today">Lịch học hôm nay</h2>
      <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('student.timetable', $student) }}">Xem cả tuần<svg class="i" aria-hidden="true"><use href="#go"/></svg></a>
    </div>
    @if ($d['today'] === [])
      <p class="muted">Hôm nay không có tiết học.</p>
    @else
      <ul class="today-list">
        @foreach (collect($d['today'])->groupBy(fn ($l) => $l['period'] <= 5 ? 'Buổi sáng' : 'Buổi chiều') as $session => $lessons)
          <li class="lesson-session">{{ $session }}<small>{{ count($lessons) }} tiết</small></li>
        @foreach ($lessons as $lesson)
          <li class="lesson-row" data-start="{{ $lesson['start'] }}" data-end="{{ $lesson['end'] }}" data-subject="{{ $lesson['subject'] }}" data-status="{{ $lesson['status'] }}">
            <div class="lesson-time" aria-hidden="true">
              <b>{{ $lesson['start'] }}</b>
              <small>{{ $lesson['end'] }}</small>
            </div>
            <span class="sr">Tiết {{ $lesson['period'] }} · {{ $lesson['start'] }}–{{ $lesson['end'] }}</span>
            <div class="lesson-main">
              <div class="lesson-title">
                <b>{{ $lesson['subject'] }}</b>
                @if ($lesson['status_label'])
                  <span class="ds-badge {{ $lesson['status'] === 'cancelled' ? 'ds-badge--bad' : 'ds-badge--warn' }}">{{ $lesson['status_label'] }}</span>
                @endif
              </div>
              <small class="lesson-sub" aria-hidden="true">Tiết {{ $lesson['period'] }}</small>
              <small class="lesson-sub">{{ $lesson['teacher'] }}@if ($lesson['room']) · {{ \App\Support\RoomName::label($lesson['room']) }}@endif</small>
              @if ($lesson['note'])
                <small class="lesson-sub">{{ $lesson['note'] }}</small>
              @endif
            </div>
          </li>
        @endforeach
        @endforeach
      </ul>
    @endif
  </section>
  </div>

  <div class="full trio">
  <section class="ds-card box" aria-labelledby="h-alert">
    <header class="box-head"><h2 id="h-alert">Cần quan tâm</h2><p>{{ count($d['alerts']) > 0 ? count($d['alerts']).' mục cần xem lại' : 'Cảnh báo trong học kỳ' }}</p></header>
    @if (! $d['has_data'])
      <p class="box-empty">Chưa có dữ liệu</p>
    @elseif ($d['alerts'] === [])
      <p class="box-empty">Chưa có môn nào cần quan tâm.</p>
    @else
      <div class="pager" data-pager data-per="3">
        <div class="slots" data-pager-body>
          @foreach ($d['alerts'] as $alert)
            <div class="slot slot--{{ $alert['level'] }}" data-pager-item>
              <span class="ds-badge {{ $badgeClass[$alert['level']] }}"><svg class="i" aria-hidden="true"><use href="#{{ $alertIcon[$alert['level']] }}"/></svg>{{ $alert['label'] }}</span>
              <p title="{{ $alert['message'] }}">{{ $alert['message'] }}</p>
            </div>
          @endforeach
        </div>
        @include('student.partials.pager-nav', ['what' => 'cảnh báo'])
      </div>
    @endif
  </section>

  <section class="ds-card box" aria-labelledby="h-goal">
    <header class="box-head"><h2 id="h-goal">Mục tiêu học kỳ</h2><p>Tiến độ so với điểm {{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'con' : 'bạn' }} đặt</p></header>
    @if (! $d['has_data'])
      <p class="box-empty">Chưa có dữ liệu</p>
    @elseif ($d['goals'] === [])
      <p class="box-empty">{{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'Con' : 'Bạn' }} chưa đặt mục tiêu cho học kỳ này.</p>
    @else
      <div class="pager" data-pager data-per="3">
        <ul class="slots" data-pager-body>
          @foreach ($d['goals'] as $g)
            <li class="slot" data-pager-item>
              <div class="slot-row"><b>{{ $g['label'] }}</b><span class="slot-num">{{ $vn($g['current']) }} / {{ $vn($g['target']) }}</span></div>
              <div class="ds-progress" role="progressbar" aria-label="Tiến độ mục tiêu {{ $g['label'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $g['percent'] }}"><span style="width:{{ $g['percent'] }}%"></span></div>
              <small>
                @if ($g['reached']) Đã đạt mục tiêu @elseif ($g['current'] === null) Chưa có điểm đã công bố @else Còn thiếu {{ $g['remaining'] }} điểm @endif
                @if ($g['provisional']) · tạm tính @endif
              </small>
            </li>
          @endforeach
          @if ($isOwner && count($d['goals']) % 3 !== 0)
            @for ($i = count($d['goals']) % 3; $i < 3; $i++)
              <li class="slot slot--add" data-pager-fill><a href="{{ route('student.goals', $student) }}">+ Thêm mục tiêu</a></li>
            @endfor
          @endif
        </ul>
        @include('student.partials.pager-nav', ['what' => 'mục tiêu'])
      </div>
    @endif
  </section>

  <section class="ds-card box dash-last" aria-labelledby="h-combo">
    <header class="box-head"><h2 id="h-combo">Điểm tổ hợp tham khảo</h2><p>Chỉ để tham khảo, không phải điểm xét tuyển</p></header>
    @if ($d['combinations'] === [])
      <p class="box-empty">{{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'Con' : 'Bạn' }} chưa chọn tổ hợp nào.</p>
    @else
      <div class="pager" data-pager data-per="1">
        <div data-pager-body>
          @foreach ($d['combinations'] as $c)
            <div class="slots" data-pager-item>
              <div class="slot slot--total">
                <p class="combo-code"><b>{{ $c['code'] }}</b> {{ $c['name'] }}<br>{{ $c['source_label'] }}@if ($c['provisional']) · tạm tính @endif</p>
                @if ($c['total'] !== null)
                  <p class="combo-total"><span class="sr">{{ $vn($c['total']) }} / {{ $vn($c['max']) }}</span><span aria-hidden="true"><b>{{ $vn($c['total']) }}</b>/{{ $vn($c['max']) }}</span></p>
                @else
                  <p class="combo-total">Chưa đủ điểm</p>
                @endif
              </div>
              <div class="slot slot--parts">
                <ul class="parts">
                  @foreach ($c['parts'] as $p)
                    <li data-score="{{ $p['average'] }}"><span class="pname">{{ $p['name'] }}</span><span class="mini"><i style="width:{{ (int) str_replace('.', '', $p['average']) }}%"></i></span><b>{{ $vn($p['average']) }}</b></li>
                  @endforeach
                </ul>
                @if ($c['missing'] !== [])
                  <small>Thiếu điểm: {{ implode(', ', $c['missing']) }}.</small>
                @endif
              </div>
            </div>
          @endforeach
        </div>
        @include('student.partials.pager-nav', ['what' => 'tổ hợp'])
      </div>
    @endif
  </section>
  </div>

  <div class="wide col">
  @include('student.partials.attendance-card')
  </div>
  <div class="col side-col">
  <section class="ds-card" aria-labelledby="h-conduct">
    <div class="row">
      <div>
        <h2 id="h-conduct">Kết quả rèn luyện</h2>
        <p class="muted">Do giáo viên chủ nhiệm đánh giá, chỉ hiện khi đã chốt @if ($d['conduct']['semester_label']) · {{ $d['conduct']['semester_label'] }}@endif</p>
      </div>
    </div>
    @php
        $conductBadge = ['tot' => 'ds-badge--ok', 'kha' => 'ds-badge--ok', 'dat' => '', 'chua_dat' => 'ds-badge--bad'];
        $conduct = $d['conduct'];
    @endphp
    @if ($conduct['rating'] === null && $conduct['year'] === null)
      <p class="muted">Giáo viên chủ nhiệm chưa công bố kết quả rèn luyện.</p>
    @else
      <ul class="list">
        @if ($conduct['rating'] !== null)
          <li>
            <div class="row"><b>{{ $conduct['semester_label'] }}</b><span class="ds-badge {{ $conductBadge[$conduct['rating']['level']] }}">{{ $conduct['rating']['label'] }}</span></div>
            @if ($conduct['rating']['note'])
              <small>Nhận xét: {{ $conduct['rating']['note'] }}</small>
            @endif
          </li>
        @else
          <li><small>Học kỳ này chưa có kết quả rèn luyện được công bố.</small></li>
        @endif
        @if ($conduct['year'] !== null)
          <li>
            <div class="row"><b>Cả năm {{ $conduct['year']['year_name'] }}</b><span class="ds-badge {{ $conductBadge[$conduct['year']['level']] }}">{{ $conduct['year']['label'] }}</span></div>
          </li>
        @endif
      </ul>
    @endif
  </section>
  @include('student.partials.homeroom-comment-card')
  </div>
</div>
</div>
@endsection

@push('scripts')
@if ($hasTrend)
<script>
  window.DASH = @json(['trend' => $trend]);
</script>
@endif
<script src="{{ asset('js/student-dashboard.js') }}"></script>
@endpush
