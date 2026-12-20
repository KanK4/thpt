@extends('layouts.teacher')

@section('title', 'Thống kê '.$subject->name.' lớp '.$class->name)

@section('content')
@php
    $fmt = static fn (?string $value): string => $value === null ? '—' : str_replace('.', ',', $value);
    $isScore = $stats['kind'] === 'score';
@endphp

<div class="tch-sheet-header-card tch-sheet-compact">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <a class="tch-back-btn" href="{{ route('teacher.scores.index') }}" title="Danh sách lớp và môn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        <span class="visually-hidden">Danh sách lớp và môn</span>
      </a>
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div class="min-w-0">
        <h1 class="h3 fw-bold mb-1">Thống kê {{ $subject->name }} · lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill"><strong>{{ $stats['student_count'] }}</strong> học sinh</span>
          <span class="tch-meta-pill">{{ $subject->type->label() }}</span>
        </div>
      </div>
    </div>

    <div class="tch-sheet-actions">
      <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
        <ul class="nav nav-pills gap-1 mb-0">
          @foreach ($semesters as $item)
            <li class="nav-item">
              <a class="nav-link @if ($item->id === $semester->id) active @endif"
                 href="{{ route('teacher.subject.stats', ['assignment' => $assignment, 'semester' => $item->id]) }}"
                 @if ($item->id === $semester->id) aria-current="page" @endif>
                Học kỳ {{ $item->number }}
              </a>
            </li>
          @endforeach
        </ul>
      </nav>
      <span class="tch-sheet-links">
        <a class="tch-back-link" href="{{ route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $semester->id]) }}">Mở bảng điểm</a>
      </span>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  @if ($isScore)
    <div class="col-md-4">
      <div class="tch-card tch-st-kpi h-100">
        <span class="tch-st-ico tch-st-ico--primary" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg></span>
        <div class="min-w-0">
          <p class="tch-st-kpi-label">ĐTB môn của lớp</p>
          <p class="tch-st-kpi-value">{{ $fmt($stats['average']) }}
            @if ($stats['provisional'])
              <span aria-hidden="true">*</span><span class="visually-hidden">(có điểm tạm tính)</span>
            @endif</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card tch-st-kpi h-100">
        <span class="tch-st-ico tch-st-ico--info" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
        <div class="min-w-0">
          <p class="tch-st-kpi-label">Học sinh có điểm</p>
          <p class="tch-st-kpi-value">{{ $stats['scored_count'] }}<span class="tch-st-of"> / {{ $stats['student_count'] }}</span></p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card tch-st-kpi h-100">
        <span class="tch-st-ico tch-st-ico--bad" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg></span>
        <div class="min-w-0">
          <p class="tch-st-kpi-label">Học sinh dưới 5,0</p>
          <p class="tch-st-kpi-value">{{ $stats['below_count'] }}@if ($stats['below_count'] > 0)<span class="ds-badge ds-badge--bad tch-st-chip">Cần quan tâm</span>@endif</p>
        </div>
      </div>
    </div>
  @else
    <div class="col-md-4">
      <div class="tch-card tch-st-kpi h-100">
        <span class="tch-st-ico tch-st-ico--ok" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M20 6 9 17l-5-5"/></svg></span>
        <div class="min-w-0">
          <p class="tch-st-kpi-label">Đạt</p>
          <p class="tch-st-kpi-value">{{ $stats['pass'] }}</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card tch-st-kpi h-100">
        <span class="tch-st-ico tch-st-ico--bad" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M18 6 6 18M6 6l12 12"/></svg></span>
        <div class="min-w-0">
          <p class="tch-st-kpi-label">Chưa đạt</p>
          <p class="tch-st-kpi-value">{{ $stats['fail'] }}</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card tch-st-kpi h-100">
        <span class="tch-st-ico tch-st-ico--muted" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12h14"/></svg></span>
        <div class="min-w-0">
          <p class="tch-st-kpi-label">Chưa có kết quả</p>
          <p class="tch-st-kpi-value">{{ $stats['none'] }}</p>
        </div>
      </div>
    </div>
  @endif
</div>

<div class="row g-3 mb-3">
  @if ($isScore)
    <div class="col-lg-7">
      <section class="tch-card h-100" aria-labelledby="h-dist">
        <h2 id="h-dist" class="h5 fw-bold mb-3">Phân bố điểm trung bình môn</h2>
        @if ($stats['scored_count'] === 0)
          <p class="text-secondary mb-0">Chưa có điểm đã công bố trong học kỳ này.</p>
        @else
          @php $tones = ['bad', 'bad', 'warn', 'info', 'ok']; @endphp
          <ul class="list-unstyled mb-0 tch-st-dist">
            @foreach ($stats['distribution'] as $bucket)
              @php $tone = $tones[$loop->index] ?? 'info'; @endphp
              <li class="tch-st-row">
                <div class="d-flex justify-content-between gap-2 mb-1">
                  <span class="fw-semibold">{{ $bucket['label'] }}</span>
                  <span class="tch-st-num">{{ $bucket['count'] }} học sinh ({{ $bucket['percent'] }}%)</span>
                </div>
                <div class="tch-st-track" role="progressbar" aria-label="{{ $bucket['label'] }}: {{ $bucket['count'] }} học sinh"
                     aria-valuenow="{{ $bucket['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                  <div class="tch-st-fill tch-st-fill--{{ $tone }}" style="--w: {{ $bucket['percent'] }}%; --i: {{ $loop->index }}"></div>
                </div>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>
  @endif

  <div class="{{ $isScore ? 'col-lg-5' : 'col-12' }}">
    <section class="tch-card h-100 tch-st-cmpcard" aria-labelledby="h-cmp">
      <h2 id="h-cmp" class="h5 fw-bold mb-3">So sánh các học kỳ</h2>
      <ul class="tch-st-cmp" aria-label="So sánh kết quả môn giữa các học kỳ">
        @foreach ($stats['comparison'] as $row)
          @php $current = $row['semester']->id === $semester->id; @endphp
          <li class="tch-st-cmp-item @if ($current) is-current @endif" style="--i: {{ $loop->index }}">
            <div class="tch-st-cmp-head">
              <span class="tch-st-cmp-name">Học kỳ {{ $row['semester']->number }}</span>
              @if ($current)
                <span class="ds-badge">Đang xem</span>
              @endif
            </div>
            <div class="tch-st-cmp-body">
              @if ($isScore)
                <div class="tch-st-cmp-stat">
                  <span class="tch-st-cmp-k">ĐTB môn</span>
                  <span class="tch-st-cmp-v">{{ $fmt($row['average']) }}</span>
                </div>
                <div class="tch-st-cmp-stat">
                  <span class="tch-st-cmp-k">Số em có điểm</span>
                  <span class="tch-st-cmp-v">{{ $row['count'] }}</span>
                </div>
              @else
                <div class="tch-st-cmp-stat">
                  <span class="tch-st-cmp-k">Đạt</span>
                  <span class="tch-st-cmp-v">{{ $row['pass'] }}</span>
                </div>
                <div class="tch-st-cmp-stat">
                  <span class="tch-st-cmp-k">Chưa đạt</span>
                  <span class="tch-st-cmp-v">{{ $row['fail'] }}</span>
                </div>
              @endif
            </div>
            @if ($isScore && $row['average'] !== null)
              <span class="tch-st-track tch-st-track--sm" aria-hidden="true"><span class="tch-st-fill tch-st-fill--primary" style="--w: {{ min(100, max(0, (float) $row['average'] * 10)) }}%; --i: {{ $loop->index }}"></span></span>
            @endif
          </li>
        @endforeach
      </ul>
    </section>
  </div>
</div>

@if ($isScore)
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-below">
    <div class="tch-card-header">
      <h2 id="h-below" class="tch-card-header-title"><span>Học sinh dưới 5,0</span></h2>
      <span class="tch-meta-pill">{{ $stats['below_count'] }} học sinh</span>
    </div>
    @if ($stats['below'] === [])
      <p class="p-3 mb-0 text-secondary">Không có học sinh nào dưới 5,0 ở môn này.</p>
    @else
      <div @class(['table-responsive', 'tch-st-scroll' => count($stats['below']) > 8]) role="region" aria-label="Danh sách học sinh dưới 5,0" tabindex="0">
        <table class="table align-middle mb-0 tch-st-table">
          <caption class="visually-hidden">Học sinh có điểm trung bình môn dưới 5,0</caption>
          <thead>
            <tr>
              <th scope="col">Mã</th>
              <th scope="col">Họ và tên</th>
              <th scope="col" class="text-end">ĐTB môn</th>
              <th scope="col">Mức</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($stats['below'] as $row)
              <tr>
                <td>{{ $row['student']->student_code }}</td>
                <th scope="row"><a class="tch-st-link" href="{{ route('teacher.subject.student', ['assignment' => $assignment, 'studentId' => $row['student']->id, 'semester' => $semester->id]) }}">{{ $row['student']->full_name }}</a></th>
                <td class="text-end">
                  {{ $fmt($row['average']) }}
                  @if ($row['provisional'])
                    <span aria-hidden="true">*</span><span class="visually-hidden">(tạm tính)</span>
                  @endif
                </td>
                <td><span class="ds-badge ds-badge--bad">Dưới 5,0</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-alert">
    <div class="tch-card-header">
      <h2 id="h-alert" class="tch-card-header-title"><span>Cảnh báo sớm của môn</span></h2>
      <span class="tch-meta-pill">{{ count($stats['alerts']) }} học sinh</span>
    </div>
    @if ($stats['alerts'] === [])
      <p class="p-3 mb-0 text-secondary">Chưa có học sinh nào cần quan tâm ở môn này.</p>
    @else
      <div @class(['table-responsive', 'tch-st-scroll' => count($stats['alerts']) > 8]) role="region" aria-label="Danh sách cảnh báo sớm" tabindex="0">
        <table class="table align-middle mb-0 tch-st-table">
          <caption class="visually-hidden">Học sinh cần quan tâm ở môn này</caption>
          <thead>
            <tr>
              <th scope="col">Mã</th>
              <th scope="col">Họ và tên</th>
              <th scope="col">Lý do</th>
              <th scope="col" class="text-end">ĐTB hiện tại</th>
              <th scope="col" class="text-end">Học kỳ trước</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($stats['alerts'] as $row)
              <tr>
                <td>{{ $row['student']->student_code }}</td>
                <th scope="row"><a class="tch-st-link" href="{{ route('teacher.subject.student', ['assignment' => $assignment, 'studentId' => $row['student']->id, 'semester' => $semester->id]) }}">{{ $row['student']->full_name }}</a></th>
                <td><span class="ds-badge ds-badge--warn">{{ $row['label'] }}</span></td>
                <td class="text-end">
                  {{ $fmt($row['average']) }}
                  @if ($row['provisional'])
                    <span aria-hidden="true">*</span><span class="visually-hidden">(tạm tính)</span>
                  @endif
                </td>
                <td class="text-end">{{ $fmt($row['previous']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <p class="small text-secondary">* Có điểm tạm tính (chưa đủ cột điểm). Chỉ tính điểm đã công bố.</p>
@else
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-fail">
    <div class="tch-card-header">
      <h2 id="h-fail" class="tch-card-header-title"><span>Học sinh chưa đạt</span></h2>
      <span class="tch-meta-pill">{{ $stats['fail'] }} học sinh</span>
    </div>
    @if ($stats['failed'] === [])
      <p class="p-3 mb-0 text-secondary">Không có học sinh nào chưa đạt trong học kỳ này.</p>
    @else
      <div @class(['table-responsive', 'tch-st-scroll' => count($stats['failed']) > 8]) role="region" aria-label="Danh sách học sinh chưa đạt" tabindex="0">
        <table class="table align-middle mb-0 tch-st-table">
          <caption class="visually-hidden">Học sinh chưa đạt môn nhận xét</caption>
          <thead>
            <tr><th scope="col">Mã</th><th scope="col">Họ và tên</th><th scope="col">Kết quả</th></tr>
          </thead>
          <tbody>
            @foreach ($stats['failed'] as $student)
              <tr>
                <td>{{ $student->student_code }}</td>
                <th scope="row"><a class="tch-st-link" href="{{ route('teacher.subject.student', ['assignment' => $assignment, 'studentId' => $student->id, 'semester' => $semester->id]) }}">{{ $student->full_name }}</a></th>
                <td><span class="ds-badge ds-badge--bad">Chưa đạt</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
  <p class="small text-secondary">Chỉ tính kết quả đã công bố.</p>
@endif
@endsection
