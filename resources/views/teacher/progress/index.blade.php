@extends('layouts.teacher')

@section('title', 'Tiến độ nhập điểm')

@section('content')
@php
    $rows = $data['progress'];
    $totals = $data['totals'];
    $groups = $data['comparison'];
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-top-bar">
    <a class="tch-back-link" href="{{ route('teacher.scores.index') }}">&larr; Danh sách lớp và môn</a>
  </div>

  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div>
        <h1 class="h3 fw-bold mb-1">Tiến độ nhập điểm</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill"><strong>{{ count($rows) }}</strong> phân công</span>
          @if ($semester->isLocked()) <span class="tch-meta-pill">Học kỳ đã khóa điểm</span> @endif
        </div>
      </div>
    </div>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route('teacher.progress.index', ['semester' => $item->id]) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>
</div>

@if ($rows === [])
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Bạn chưa có phân công dạy nào trong năm học hiện tại.</p>
  </div>
@else
  <div class="row g-3 mb-3 prg-stats">
    <div class="col-md-4">
      <div class="tch-card h-100 prg-stat prg-stat--ok">
        <p class="small text-secondary fw-semibold mb-1"><span class="prg-dot" aria-hidden="true"></span>Điểm đã công bố</p>
        <p class="display-6 fw-bold mb-0" data-count>{{ $totals['published'] }}</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100 prg-stat prg-stat--draft">
        <p class="small text-secondary fw-semibold mb-1"><span class="prg-dot" aria-hidden="true"></span>Điểm nháp chưa công bố</p>
        <p class="display-6 fw-bold mb-0" data-count>{{ $totals['draft'] }}</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100 prg-stat prg-stat--empty">
        <p class="small text-secondary fw-semibold mb-1"><span class="prg-dot" aria-hidden="true"></span>Ô điểm còn trống</p>
        <p class="display-6 fw-bold mb-0" data-count>{{ $totals['empty'] }}</p>
      </div>
    </div>
  </div>

  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-progress">
    <div class="tch-card-header">
      <h2 id="h-progress" class="tch-card-header-title"><span>Tiến độ từng lớp và môn</span></h2>
      <span class="prg-legend" aria-hidden="true"><i class="prg-key prg-key--ok"></i>Đã công bố <i class="prg-key prg-key--draft"></i>Nháp <i class="prg-key prg-key--empty"></i>Còn trống</span>
      <span class="tch-meta-pill">Tính trên mọi cột điểm của học kỳ</span>
    </div>

    <div class="table-responsive" role="region" aria-label="Bảng tiến độ nhập điểm" tabindex="0">
      <table class="table align-middle mb-0 prg-table">
        <caption class="visually-hidden">Tiến độ nhập và công bố điểm của từng lớp và môn, học kỳ {{ $semester->number }}</caption>
        <thead>
          <tr>
            <th scope="col">Lớp</th>
            <th scope="col">Môn</th>
            <th scope="col" class="text-end">Sĩ số</th>
            <th scope="col" style="min-width: 12rem;">Đã nhập</th>
            <th scope="col" class="text-end">Đã công bố</th>
            <th scope="col" class="text-end">Nháp chưa công bố</th>
            <th scope="col" class="text-end">Còn trống</th>
            <th scope="col"><span class="visually-hidden">Thao tác</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            @php $assignment = $row['assignment']; @endphp
            <tr>
              <th scope="row">{{ $row['class'] }}</th>
              <td>{{ $row['subject'] }}</td>
              <td class="text-end">{{ $row['students'] }}</td>
              @if ($row['kind'] === 'score')
                <td>
                  <div class="d-flex justify-content-between small fw-semibold mb-1">
                    <span>{{ $row['published'] + $row['draft'] }}/{{ $row['expected'] }} ô</span>
                    <span>{{ $row['entered_percent'] }}%</span>
                  </div>
                  <div class="progress prg-bar" role="progressbar" aria-label="Lớp {{ $row['class'] }} môn {{ $row['subject'] }}: đã nhập {{ $row['entered_percent'] }}%"
                       aria-valuenow="{{ $row['entered_percent'] }}" aria-valuemin="0" aria-valuemax="100" style="height: .6rem;">
                    <div class="prg-seg prg-seg--ok" data-w="{{ min(100, (float) $row['published_percent']) }}" style="width: {{ min(100, (float) $row['published_percent']) }}%"></div>
                    <div class="prg-seg prg-seg--draft" data-w="{{ max(0, min(100, (float) $row['entered_percent'] - (float) $row['published_percent'])) }}" style="width: {{ max(0, min(100, (float) $row['entered_percent'] - (float) $row['published_percent'])) }}%"></div>
                  </div>
                </td>
                <td class="text-end">{{ $row['published'] }} <span class="small text-secondary">({{ $row['published_percent'] }}%)</span></td>
                <td class="text-end">
                  {{ $row['draft'] }}
                  @if ($row['draft'] > 0 && ! $row['locked'])
                    <span class="badge text-bg-warning prg-need">Cần công bố</span>
                  @endif
                </td>
                <td class="text-end @if ($row['empty'] > 0) prg-empty @endif">{{ $row['empty'] }}</td>
              @else
                <td colspan="4" class="text-secondary">Môn nhận xét hoặc môn không nhập điểm số ở khối này.</td>
              @endif
              <td class="text-end">
                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $semester->id]) }}">
                    <span>Mở bảng điểm</span><span class="visually-hidden"> lớp {{ $row['class'] }} môn {{ $row['subject'] }}</span>
                  </a>
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.subject.stats', ['assignment' => $assignment, 'semester' => $semester->id]) }}">
                    <span>Thống kê</span><span class="visually-hidden"> lớp {{ $row['class'] }} môn {{ $row['subject'] }}</span>
                  </a>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <section class="tch-card mb-3" aria-labelledby="h-compare">
    <h2 id="h-compare" class="h5 fw-bold mb-1">So sánh các lớp cùng môn</h2>
    <p class="small text-secondary mb-3">Chỉ tính điểm đã công bố, chỉ gồm môn bạn dạy từ hai lớp trở lên. Lớp có ĐTB môn cao nhất xếp trước. Dấu * là có điểm tạm tính (chưa đủ cột điểm).</p>

    @if ($groups === [])
      <p class="text-secondary mb-0">Chưa có môn nào bạn dạy từ hai lớp trở lên (không tính môn nhận xét).</p>
    @else
      @foreach ($groups as $group)
        <h3 class="h6 fw-bold mt-3 mb-2">{{ $group['subject'] }}</h3>
        <div class="table-responsive" role="region" aria-label="So sánh các lớp môn {{ $group['subject'] }}" tabindex="0">
          <table class="table align-middle mb-0">
            <caption class="visually-hidden">So sánh điểm trung bình môn {{ $group['subject'] }} giữa các lớp, học kỳ {{ $semester->number }}</caption>
            <thead>
              <tr>
                <th scope="col">Lớp</th>
                <th scope="col" class="text-end">ĐTB môn</th>
                <th scope="col" class="text-end">Số em có điểm</th>
                <th scope="col" class="text-end">Dưới 5,0</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($group['rows'] as $item)
                <tr class="@if ($loop->first && count($group['rows']) > 1) prg-best @endif">
                  <th scope="row">{{ $item['class'] }}@if ($loop->first && count($group['rows']) > 1) <span class="prg-top" title="ĐTB môn cao nhất">&#9733;</span>@endif</th>
                  <td class="text-end fw-semibold">
                    <div class="prg-avg">
                      @if ($item['average'] !== null)
                        <span class="prg-avg-bar" aria-hidden="true"><span style="width: {{ min(100, max(0, (float) $item['average'] * 10)) }}%"></span></span>
                      @endif
                      <span>{{ $vn($item['average']) }}@if ($item['average'] !== null && $item['provisional'])<span aria-hidden="true">*</span><span class="visually-hidden">(tạm tính)</span>@endif</span>
                    </div>
                  </td>
                  <td class="text-end">{{ $item['scored'] }}/{{ $item['students'] }}</td>
                  <td class="text-end">{{ $item['below'] }} <span class="small text-secondary">({{ $item['below_percent'] }}%)</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endforeach
    @endif
  </section>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/teacher-progress.js') }}" defer></script>
@endpush
