@extends('layouts.teacher')

@section('title', 'Thống kê '.$subject->name.' lớp '.$class->name)

@section('content')
@php
    $fmt = static fn (?string $value): string => $value === null ? '—' : str_replace('.', ',', $value);
    $isScore = $stats['kind'] === 'score';
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-top-bar">
    <a class="tch-back-link" href="{{ route('teacher.scores.index') }}">&larr; Danh sách lớp và môn</a>
    <a class="tch-back-link" href="{{ route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $semester->id]) }}">Mở bảng điểm</a>
  </div>

  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Thống kê {{ $subject->name }} · lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill"><strong>{{ $stats['student_count'] }}</strong> học sinh</span>
          <span class="tch-meta-pill">{{ $subject->type->label() }}</span>
        </div>
      </div>
    </div>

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
  </div>
</div>

<div class="row g-3 mb-3">
  @if ($isScore)
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">ĐTB môn của lớp</p>
        <p class="display-6 fw-bold mb-0">
          {{ $fmt($stats['average']) }}
          @if ($stats['provisional'])
            <span aria-hidden="true">*</span><span class="visually-hidden">(có điểm tạm tính)</span>
          @endif
        </p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Học sinh có điểm</p>
        <p class="display-6 fw-bold mb-0">{{ $stats['scored_count'] }}<span class="fs-5 text-secondary"> / {{ $stats['student_count'] }}</span></p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Học sinh dưới 5,0</p>
        <p class="display-6 fw-bold mb-0">{{ $stats['below_count'] }}</p>
      </div>
    </div>
  @else
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Đạt</p>
        <p class="display-6 fw-bold mb-0">{{ $stats['pass'] }}</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Chưa đạt</p>
        <p class="display-6 fw-bold mb-0">{{ $stats['fail'] }}</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Chưa có kết quả</p>
        <p class="display-6 fw-bold mb-0">{{ $stats['none'] }}</p>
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
          <ul class="list-unstyled mb-0">
            @foreach ($stats['distribution'] as $bucket)
              <li class="mb-3">
                <div class="d-flex justify-content-between mb-1">
                  <span class="fw-semibold">{{ $bucket['label'] }}</span>
                  <span>{{ $bucket['count'] }} học sinh ({{ $bucket['percent'] }}%)</span>
                </div>
                <div class="progress" role="progressbar" aria-label="{{ $bucket['label'] }}: {{ $bucket['count'] }} học sinh"
                     aria-valuenow="{{ $bucket['percent'] }}" aria-valuemin="0" aria-valuemax="100" style="height: .75rem;">
                  <div class="progress-bar" style="width: {{ $bucket['percent'] }}%"></div>
                </div>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>
  @endif

  <div class="{{ $isScore ? 'col-lg-5' : 'col-12' }}">
    <section class="tch-card h-100" aria-labelledby="h-cmp">
      <h2 id="h-cmp" class="h5 fw-bold mb-3">So sánh các học kỳ</h2>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <caption class="visually-hidden">So sánh kết quả môn giữa các học kỳ</caption>
          <thead>
            <tr>
              <th scope="col">Học kỳ</th>
              @if ($isScore)
                <th scope="col" class="text-end">ĐTB môn</th>
                <th scope="col" class="text-end">Số em có điểm</th>
              @else
                <th scope="col" class="text-end">Đạt</th>
                <th scope="col" class="text-end">Chưa đạt</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @foreach ($stats['comparison'] as $row)
              <tr>
                <th scope="row">Học kỳ {{ $row['semester']->number }}@if ($row['semester']->id === $semester->id) (đang xem)@endif</th>
                @if ($isScore)
                  <td class="text-end">{{ $fmt($row['average']) }}</td>
                  <td class="text-end">{{ $row['count'] }}</td>
                @else
                  <td class="text-end">{{ $row['pass'] }}</td>
                  <td class="text-end">{{ $row['fail'] }}</td>
                @endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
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
      <div class="table-responsive" role="region" aria-label="Danh sách học sinh dưới 5,0" tabindex="0" style="max-height: 24rem; overflow: auto;">
        <table class="table align-middle mb-0">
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
                <th scope="row"><a href="{{ route('teacher.subject.student', ['assignment' => $assignment, 'studentId' => $row['student']->id, 'semester' => $semester->id]) }}">{{ $row['student']->full_name }}</a></th>
                <td class="text-end">
                  {{ $fmt($row['average']) }}
                  @if ($row['provisional'])
                    <span aria-hidden="true">*</span><span class="visually-hidden">(tạm tính)</span>
                  @endif
                </td>
                <td><span class="badge text-bg-danger">Dưới 5,0</span></td>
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
      <div class="table-responsive" role="region" aria-label="Danh sách cảnh báo sớm" tabindex="0" style="max-height: 24rem; overflow: auto;">
        <table class="table align-middle mb-0">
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
                <th scope="row"><a href="{{ route('teacher.subject.student', ['assignment' => $assignment, 'studentId' => $row['student']->id, 'semester' => $semester->id]) }}">{{ $row['student']->full_name }}</a></th>
                <td><span class="badge text-bg-warning">{{ $row['label'] }}</span></td>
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
      <div class="table-responsive" role="region" aria-label="Danh sách học sinh chưa đạt" tabindex="0" style="max-height: 24rem; overflow: auto;">
        <table class="table align-middle mb-0">
          <caption class="visually-hidden">Học sinh chưa đạt môn nhận xét</caption>
          <thead>
            <tr><th scope="col">Mã</th><th scope="col">Họ và tên</th><th scope="col">Kết quả</th></tr>
          </thead>
          <tbody>
            @foreach ($stats['failed'] as $student)
              <tr>
                <td>{{ $student->student_code }}</td>
                <th scope="row"><a href="{{ route('teacher.subject.student', ['assignment' => $assignment, 'studentId' => $student->id, 'semester' => $semester->id]) }}">{{ $student->full_name }}</a></th>
                <td><span class="badge text-bg-danger">Chưa đạt</span></td>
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
