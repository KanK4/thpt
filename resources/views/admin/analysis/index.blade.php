@extends('layouts.admin')

@section('title', 'Phân tích học tập')

@push('head')
<link rel="stylesheet" href="{{ asset('css/analysis.css') }}">
<script src="{{ asset('js/analysis.js') }}" defer></script>
@endpush

@section('content')
@php
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
    $pct = static fn (int $part, int $whole): int => $whole > 0 ? (int) round($part / $whole * 100) : 0;
    $ratingCases = \App\Enums\AcademicRating::cases();
@endphp
<div class="an">
  <div class="an-head">
    <div>
      <h1>Phân tích học tập</h1>
      <p>Chỉ tính điểm đã công bố. Kết quả xếp theo Thông tư 22/2021/TT-BGDĐT.</p>
    </div>
    @if ($semester)
      <form class="an-filter" method="GET" action="{{ route('admin.analysis.index') }}">
        <label>Học kỳ
          <select name="semester" class="form-select" data-autosubmit>
            @foreach ($semesters as $item)
              <option value="{{ $item->id }}" @selected($item->id === $semester->id)>Học kỳ {{ $item->number }}</option>
            @endforeach
          </select>
        </label>
        <label>Khối
          <select name="grade" class="form-select" data-autosubmit>
            <option value="">Toàn trường</option>
            @foreach ([10, 11, 12] as $g)
              <option value="{{ $g }}" @selected($g === $grade)>Khối {{ $g }}</option>
            @endforeach
          </select>
        </label>
        <noscript><button class="btn btn-outline-primary" type="submit">Xem</button></noscript>
      </form>
    @endif
  </div>

  @if (! $d || $d['students'] === 0)
    <div class="an-card an-empty">Chưa có lớp hoặc học sinh nào để phân tích. Hãy kiểm tra năm học hiện tại và danh sách lớp.</div>
  @else
    <div class="an-kpis">
      <div class="an-kpi"><span>Điểm trung bình</span><b>{{ $vn($d['average']) }}</b><small>{{ $d['withoutScores'] }} em chưa có điểm</small></div>
      <div class="an-kpi"><span>Học sinh</span><b data-num>{{ $d['students'] }}</b><small>{{ $d['classCount'] }} lớp</small></div>
      <div class="an-kpi an-kpi--ok"><span>Tốt và Khá</span><b>{{ $pct($d['ratings']['tot'] + $d['ratings']['kha'], $d['rated']) }}%</b><small>trên {{ $d['rated'] }} em đã xếp loại</small></div>
      <div class="an-kpi an-kpi--warn"><span>Cần quan tâm</span><b data-num>{{ $d['atRisk'] }}</b><small>dưới ngưỡng, giảm điểm hoặc sát ngưỡng</small></div>
    </div>

    @include('partials.ai-summary', [
        'action' => route('admin.analysis.summary'),
        'enabled' => $aiEnabled,
        'fields' => ['semester' => $semester->id, 'grade' => $grade],
    ])

    <div class="an-grid">
      <section class="an-card" aria-labelledby="h-rate">
        <h2 id="h-rate">Kết quả học tập</h2>
        @foreach ($ratingCases as $r)
          @php $n = $d['ratings'][$r->value]; @endphp
          <div class="an-row">
            <span>{{ $r->label() }}</span><span>{{ $n }} em · {{ $pct($n, $d['rated']) }}%</span>
            <div class="an-bar" aria-hidden="true"><i class="an-c{{ $loop->index }}" style="width:{{ $pct($n, $d['rated']) }}%"></i></div>
          </div>
        @endforeach
      </section>

      <section class="an-card" aria-labelledby="h-conduct">
        <h2 id="h-conduct">Rèn luyện (đã chốt)</h2>
        @php $conductTotal = array_sum($d['conduct']); @endphp
        @if ($conductTotal === 0)
          <p class="an-empty">Chưa có lớp nào chốt đánh giá rèn luyện ở học kỳ này.</p>
        @else
          @foreach (\App\Enums\ConductLevel::cases() as $c)
            @php $n = $d['conduct'][$c->value]; @endphp
            <div class="an-row">
              <span>{{ $c->label() }}</span><span>{{ $n }} em · {{ $pct($n, $conductTotal) }}%</span>
              <div class="an-bar" aria-hidden="true"><i class="an-c{{ $loop->index }}" style="width:{{ $pct($n, $conductTotal) }}%"></i></div>
            </div>
          @endforeach
        @endif
      </section>

      <section class="an-card" aria-labelledby="h-grade">
        <h2 id="h-grade">So sánh khối</h2>
        @foreach ($d['grades'] as $level => $g)
          <div class="an-row">
            <span>Khối {{ $level }} <small>({{ $g['students'] }} em)</small></span><span>{{ $vn($g['average']) }}</span>
            <div class="an-bar" aria-hidden="true"><i style="width:{{ (float) ($g['average'] ?? 0) * 10 }}%"></i></div>
          </div>
        @endforeach
      </section>

      <section class="an-card" aria-labelledby="h-trend">
        <h2 id="h-trend">Điểm trung bình theo học kỳ</h2>
        @foreach ($trend as $t)
          <div class="an-row">
            <span>Học kỳ {{ $t['number'] }}</span><span>{{ $t['average'] === null ? 'Chưa có dữ liệu' : $vn($t['average']) }}</span>
            <div class="an-bar" aria-hidden="true"><i style="width:{{ (float) ($t['average'] ?? 0) * 10 }}%"></i></div>
          </div>
        @endforeach
      </section>
    </div>

    <section class="an-card" aria-labelledby="h-sub">
      <h2 id="h-sub">Điểm theo môn <small>môn thấp nhất xếp trước</small></h2>
      @if ($d['subjects'] === [])
        <p class="an-empty">Chưa có điểm đã công bố.</p>
      @else
        <div class="an-subjects">
          @foreach ($d['subjects'] as $s)
            <div class="an-row">
              <span>{{ $s['name'] }}</span><span><b>{{ $vn($s['average']) }}</b> · {{ $s['below'] }} em dưới 5 ({{ $s['below_percent'] }}%)</span>
              <div class="an-bar" aria-hidden="true"><i style="width:{{ (float) $s['average'] * 10 }}%"></i></div>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    <section class="an-card" aria-labelledby="h-class">
      <h2 id="h-class">So sánh lớp <small>bấm tiêu đề cột để sắp xếp</small></h2>
      <div class="an-tablewrap" role="region" aria-label="Bảng so sánh lớp, cuộn ngang nếu cần" tabindex="0">
        <table class="an-table" data-sortable>
          <thead>
            <tr>
              @foreach (['Lớp', 'Sĩ số', 'ĐTB', 'Tốt và Khá', 'Có môn dưới 5', 'Cần quan tâm'] as $head)
                <th scope="col"><button type="button">{{ $head }}</button></th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($d['classes'] as $c)
              <tr>
                <th scope="row" data-v="{{ $c['name'] }}">{{ $c['name'] }}</th>
                <td data-v="{{ $c['students'] }}">{{ $c['students'] }}</td>
                <td data-v="{{ $c['average'] ?? -1 }}">{{ $vn($c['average']) }}</td>
                <td data-v="{{ $c['good_percent'] }}">{{ $c['good_percent'] }}%</td>
                <td data-v="{{ $c['below'] }}">{{ $c['below'] }}</td>
                <td data-v="{{ $c['at_risk'] }}">{{ $c['at_risk'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
</div>
@endsection
