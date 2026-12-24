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
    {{-- ĐÃ SỬA CẤU TRÚC: gộp 4 thẻ số và thẻ "Kết quả học tập" thành một bảng tổng quan --}}
    @php $good = $pct($d['ratings']['tot'] + $d['ratings']['kha'], $d['rated']); @endphp
    <section class="an-card an-hero" aria-labelledby="h-rate">
      <div class="an-score" style="--p:{{ (float) ($d['average'] ?? 0) * 10 }}">
        <div><b>{{ $vn($d['average']) }}</b><span>Điểm trung bình</span></div>
      </div>
      <div class="an-dist">
        <h2 id="h-rate">Kết quả học tập</h2>
        <p class="an-lead"><b>{{ $good }}%</b> Tốt và Khá, trên {{ $d['rated'] }} em đã xếp loại</p>
        <div class="an-stack" aria-hidden="true">
          @foreach ($ratingCases as $r)
            <i class="an-c{{ $loop->index }}" style="flex-grow:{{ $d['ratings'][$r->value] }}"></i>
          @endforeach
        </div>
        <ul class="an-legend">
          @foreach ($ratingCases as $r)
            @php $n = $d['ratings'][$r->value]; @endphp
            <li><i class="an-c{{ $loop->index }}"></i>{{ $r->label() }}<b>{{ $n }} em</b><small>{{ $pct($n, $d['rated']) }}%</small></li>
          @endforeach
        </ul>
      </div>
      <dl class="an-stats">
        <div><dt>Học sinh</dt><dd data-num>{{ $d['students'] }}</dd></div>
        <div><dt>Số lớp</dt><dd>{{ $d['classCount'] }}</dd></div>
        <div><dt>Chưa có điểm</dt><dd>{{ $d['withoutScores'] }}</dd></div>
        <div class="an-risk"><dt>Cần quan tâm <small>dưới ngưỡng, giảm điểm hoặc sát ngưỡng</small></dt><dd data-num>{{ $d['atRisk'] }}</dd></div>
      </dl>
    </section>

    @include('partials.ai-summary', [
        'action' => route('admin.analysis.summary'),
        'enabled' => $aiEnabled,
        'fields' => ['semester' => $semester->id, 'grade' => $grade],
    ])

    <div class="an-grid">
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

      {{-- ĐÃ SỬA CẤU TRÚC: thanh ngang đổi thành biểu đồ cột --}}
      <section class="an-card" aria-labelledby="h-grade">
        <h2 id="h-grade">So sánh khối</h2>
        <div class="an-cols">
          @foreach ($d['grades'] as $level => $g)
            <div class="an-col">
              <b>{{ $vn($g['average']) }}</b>
              <div aria-hidden="true"><i style="height:{{ (float) ($g['average'] ?? 0) * 10 }}%"></i></div>
              <span>Khối {{ $level }}<small>{{ $g['students'] }} em</small></span>
            </div>
          @endforeach
        </div>
      </section>

      <section class="an-card" aria-labelledby="h-trend">
        <h2 id="h-trend">Điểm trung bình theo học kỳ</h2>
        <div class="an-cols">
          @foreach ($trend as $t)
            <div class="an-col">
              <b>{{ $t['average'] === null ? '—' : $vn($t['average']) }}</b>
              <div aria-hidden="true"><i style="height:{{ (float) ($t['average'] ?? 0) * 10 }}%"></i></div>
              <span>Học kỳ {{ $t['number'] }}@if ($t['average'] === null)<small>Chưa có dữ liệu</small>@endif</span>
            </div>
          @endforeach
        </div>
      </section>
    </div>

    <section class="an-card" aria-labelledby="h-sub">
      {{-- ĐÃ SỬA CẤU TRÚC: thêm nút đổi cách xếp môn --}}
      <div class="an-cardhead">
        <h2 id="h-sub">Điểm theo môn</h2>
        <div class="an-seg" role="group" aria-label="Xếp môn theo" data-subsort hidden>
          <button type="button" data-key="avg" aria-pressed="true">Điểm thấp trước</button>
          <button type="button" data-key="below" aria-pressed="false">Nhiều em dưới 5</button>
        </div>
      </div>
      @if ($d['subjects'] === [])
        <p class="an-empty">Chưa có điểm đã công bố.</p>
      @else
        <div class="an-subjects">
          @foreach ($d['subjects'] as $s)
            <div class="an-row" data-avg="{{ $s['average'] }}" data-below="{{ $s['below'] }}">
              <span>{{ $s['name'] }}</span><span><em>{{ $s['below'] }} em dưới 5 ({{ $s['below_percent'] }}%)</em><b>{{ $vn($s['average']) }}</b></span>
              <div class="an-bar" aria-hidden="true"><i style="width:{{ (float) $s['average'] * 10 }}%"></i></div>
            </div>
          @endforeach
        </div>
      @endif
    </section>

    <section class="an-card" aria-labelledby="h-class">
      <h2 id="h-class">So sánh lớp <small>bấm tiêu đề cột để sắp xếp</small></h2>
      {{-- ĐÃ SỬA CẤU TRÚC: ô chọn sắp xếp cho điện thoại, thanh so sánh ở cột "Cần quan tâm" --}}
      <label class="an-mobsort" hidden>Sắp xếp theo
        <select class="form-select" data-mobsort>
          <option value="0:asc">Tên lớp</option>
          <option value="5:desc">Cần quan tâm nhiều nhất</option>
          <option value="4:desc">Nhiều em có môn dưới 5</option>
          <option value="2:asc">ĐTB thấp nhất</option>
          <option value="3:asc">Tỉ lệ Tốt và Khá thấp nhất</option>
        </select>
      </label>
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
            @php $maxRisk = max(1, ...array_column($d['classes'], 'at_risk')); @endphp
            @foreach ($d['classes'] as $c)
              <tr>
                <th scope="row" data-v="{{ $c['name'] }}">{{ $c['name'] }}</th>
                <td data-label="Sĩ số" data-v="{{ $c['students'] }}">{{ $c['students'] }}</td>
                <td data-label="ĐTB" data-v="{{ $c['average'] ?? -1 }}">{{ $vn($c['average']) }}</td>
                <td data-label="Tốt và Khá" data-v="{{ $c['good_percent'] }}">{{ $c['good_percent'] }}%</td>
                <td data-label="Có môn dưới 5" data-v="{{ $c['below'] }}">{{ $c['below'] }}</td>
                <td class="an-heat" data-label="Cần quan tâm" data-v="{{ $c['at_risk'] }}" style="--h:{{ (int) round($c['at_risk'] / $maxRisk * 100) }}%"><span>{{ $c['at_risk'] }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
</div>
@endsection
