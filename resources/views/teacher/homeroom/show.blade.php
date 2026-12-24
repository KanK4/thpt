@extends('layouts.teacher')

@section('title', 'Lớp chủ nhiệm '.$class->name)

@section('content')
@php
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
    $rated = $summary['rated_count'];
    $percent = static fn (int $count): int => $rated > 0 ? (int) round($count / $rated * 100) : 0;
    $mark = $summary['provisional'] ? '*' : '';
@endphp

@include('teacher.homeroom._tabs', ['active' => 'overview'])

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Lớp chủ nhiệm {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill">Sĩ số <strong>{{ $summary['student_count'] }}</strong> học sinh</span>
        </div>
      </div>
    </div>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route('teacher.homeroom.show', ['schoolClass' => $class, 'semester' => $item->id]) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>

  @if ($classes->count() > 1)
    <nav class="mt-3 d-flex flex-wrap gap-2" aria-label="Chọn lớp chủ nhiệm">
      @foreach ($classes as $item)
        <a class="tch-back-link" href="{{ route('teacher.homeroom.show', $item) }}" @if ($item->id === $class->id) aria-current="page" @endif>{{ $item->name }}</a>
      @endforeach
    </nav>
  @endif
</div>

<p class="text-secondary small mb-3">Chỉ tính điểm đã công bố. Kết quả học tập xếp theo Thông tư 22/2021/TT-BGDĐT.@if ($summary['provisional']) Dấu * là có môn tạm tính (chưa đủ điểm).@endif</p>

@if ($rated === 0)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Chưa có đủ điểm đã công bố để tổng hợp cho học kỳ này.</p>
  </div>
@endif

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="tch-card h-100 prg-stat prg-stat--blue">
      <p class="text-secondary small fw-semibold text-uppercase mb-1"><span class="prg-dot" aria-hidden="true"></span>Điểm trung bình lớp</p>
      <p class="h2 fw-bold mb-0" @if ($summary['class_average'] !== null) data-count-dec="{{ $summary['class_average'] }}" data-count-mark="{{ $mark }}" @endif>{{ $vn($summary['class_average']) }}{{ $summary['class_average'] !== null ? $mark : '' }}</p>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="tch-card h-100 prg-stat prg-stat--ok">
      <p class="text-secondary small fw-semibold text-uppercase mb-1"><span class="prg-dot" aria-hidden="true"></span>Số học sinh</p>
      <p class="h2 fw-bold mb-0" data-count>{{ $summary['student_count'] }}</p>
      @if ($summary['without_scores'] > 0)
        <p class="small text-secondary mb-0">{{ $summary['without_scores'] }} em chưa có điểm công bố</p>
      @endif
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="tch-card h-100 prg-stat prg-stat--draft">
      <p class="text-secondary small fw-semibold text-uppercase mb-1"><span class="prg-dot" aria-hidden="true"></span>Học sinh cần quan tâm</p>
      <p class="h2 fw-bold mb-0" data-count>{{ count($alerts) }}</p>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="tch-card h-100 prg-stat prg-stat--red">
      <p class="text-secondary small fw-semibold text-uppercase mb-1"><span class="prg-dot" aria-hidden="true"></span>Dưới 5,0 ít nhất một môn</p>
      <p class="h2 fw-bold mb-0" data-count>{{ $summary['below_pass_students'] }}</p>
    </div>
  </div>
</div>

@include('partials.ai-summary', [
    'action' => route('teacher.homeroom.summary', $class),
    'enabled' => $aiEnabled,
    'fields' => ['semester' => $semester->id],
])

@php
    $mxSubjects = $matrix['subjects'];
    $mxComments = $matrix['comment_subjects'];
    $mxRows = $matrix['rows'];
    $mxPeriod = ['schoolClass' => $class, 'semester' => $semester->id];
@endphp
<section class="tch-card mb-3" aria-labelledby="h-mx">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
      <h2 id="h-mx" class="h5 fw-bold mb-1">Điểm các môn của lớp</h2>
      <p class="text-secondary small mb-0">Điểm trung bình học kỳ {{ $semester->number }} của {{ count($mxRows) }} học sinh. Ô đỏ là dưới 5,0. Bấm tiêu đề cột để sắp xếp, vuốt ngang để xem thêm môn.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.homeroom.scores', ['schoolClass' => $class, 'period' => 'year']) }}">Xem cả năm</a>
      <a class="btn btn-sm btn-outline-secondary" href="{{ route('teacher.homeroom.scores.export-xlsx', $mxPeriod) }}">Tải Excel</a>
    </div>
  </div>

  @if ($mxSubjects === [] && $mxComments === [])
    <p class="hr-empty hr-empty--warn mb-0"><span aria-hidden="true">&#9203;</span> Chưa có điểm đã công bố cho học kỳ này.</p>
  @else
    <div class="hr-mx" data-hr-more data-hr-limit="all" data-hr-sort role="region" aria-label="Bảng điểm các môn của cả lớp, cuộn ngang để xem thêm môn" tabindex="0">
      <table class="table align-middle mb-0 hr-mx-table">
        <caption class="visually-hidden">Điểm trung bình từng môn của học sinh lớp {{ $class->name }}, học kỳ {{ $semester->number }}</caption>
        <thead>
          <tr>
            <th scope="col" class="hr-mx-name" aria-sort="none" data-sort="name"><button type="button" class="hr-sort">Học sinh</button></th>
            @foreach ($mxSubjects as $name)
              <th scope="col" aria-sort="none" data-sort="num"><button type="button" class="hr-sort">{{ $name }}</button></th>
            @endforeach
            @foreach ($mxComments as $name)
              <th scope="col">{{ $name }}</th>
            @endforeach
            <th scope="col" aria-sort="none" data-sort="num"><button type="button" class="hr-sort">ĐTB chung</button></th>
            <th scope="col">Xếp loại</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($mxRows as $row)
            @php
                $nameParts = explode(' ', trim($row['student']->full_name));
                $given = end($nameParts);
            @endphp
            <tr data-search="{{ mb_strtolower($row['student']->student_code.' '.$row['student']->full_name) }}">
              <th scope="row" class="hr-mx-name" data-v="{{ $given.' '.$row['student']->full_name }}">
                <span class="fw-semibold">{{ $row['student']->full_name }}</span>
                <span class="hr-mx-sub"><span class="score-code">{{ $row['student']->student_code }}</span>
                  <a class="hr-profile ms-1" href="{{ route('teacher.homeroom.report-card', ['schoolClass' => $class, 'studentId' => $row['student']->id, 'semester' => $semester->id]) }}" aria-label="Phiếu điểm của {{ $row['student']->full_name }}">Phiếu điểm</a>
                </span>
              </th>
              @foreach ($mxSubjects as $id => $name)
                @php $cell = $row['cells'][$id] ?? null; @endphp
                @if ($cell === null)
                  <td class="text-secondary" data-v="">—</td>
                @else
                  <td class="@if ($cell['below']) hr-mx-low @endif" data-v="{{ $cell['average'] }}">{{ $vn($cell['average']) }}{{ $cell['provisional'] ? '*' : '' }}</td>
                @endif
              @endforeach
              @foreach ($mxComments as $id => $name)
                @php $passed = $row['comments'][$id] ?? null; @endphp
                <td class="@if ($passed === false) hr-mx-low @endif">{{ $passed === null ? 'Chưa có' : ($passed ? 'Đạt' : 'Chưa đạt') }}</td>
              @endforeach
              <td class="hr-mx-avg" data-v="{{ $row['overall'] }}">{{ $vn($row['overall']) }}{{ $row['overall'] !== null && $row['provisional'] ? '*' : '' }}</td>
              <td>
                @if ($row['rating'] === null)
                  <span class="text-secondary small">Chưa xếp loại</span>
                @else
                  <span class="ds-badge">{{ $row['rating']->label() }}</span>{{ $row['provisional'] ? '*' : '' }}
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<section class="tch-card mb-3" aria-labelledby="h-att">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 id="h-att" class="h5 fw-bold mb-0">Chuyên cần hôm nay</h2>
    <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.homeroom.attendance', $class) }}">{{ $attendance['recorded'] ? 'Xem hoặc sửa điểm danh' : 'Điểm danh' }}</a>
  </div>

  @if (! $attendance['lesson_day'])
    <p class="hr-empty mb-0"><span aria-hidden="true">&#128564;</span> Hôm nay lớp không có tiết học.</p>
  @elseif (! $attendance['recorded'])
    <p class="hr-empty hr-empty--warn mb-0"><span aria-hidden="true">&#9203;</span> Chưa điểm danh hôm nay.</p>
  @else
    <div class="tch-meta-list mb-3">
      <span class="tch-meta-pill">Đi học <strong>{{ $attendance['present'] }}/{{ $attendance['total'] }}</strong> ({{ $attendance['rate'] }}%)</span>
      <span class="tch-meta-pill">Vắng <strong>{{ $attendance['absent'] }}</strong></span>
      <span class="tch-meta-pill">Đi muộn <strong>{{ $attendance['late'] }}</strong></span>
    </div>
    @if ($attendance['list'] === [])
      <p class="hr-empty hr-empty--ok mb-0"><span aria-hidden="true">&#127881;</span> Cả lớp có mặt đầy đủ.</p>
    @else
      <ul class="list-unstyled mb-0">
        @foreach ($attendance['list'] as $mark)
          <li class="border-top py-2 d-flex flex-wrap align-items-center gap-2">
            <span class="score-code">{{ $mark['student']->student_code }}</span>
            <span class="fw-semibold">{{ $mark['student']->full_name }}</span>
            <span class="ds-badge">{{ $mark['status']->label() }}</span>
            @if ($mark['note']) <span class="small text-secondary">{{ $mark['note'] }}</span> @endif
          </li>
        @endforeach
      </ul>
    @endif
  @endif
</section>

<section class="tch-card mb-3" aria-labelledby="h-abs">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 id="h-abs" class="h5 fw-bold mb-0">Nghỉ nhiều trong học kỳ</h2>
    <span class="tch-meta-pill">{{ count($absences) }} em</span>
  </div>
  <p class="text-secondary small mb-3">Tính em vắng từ {{ $absenceMinDays }} buổi (điểm danh ngày) hoặc từ {{ $absenceMinPeriods }} tiết (điểm danh của giáo viên bộ môn, mọi môn). Chỉ tính vắng có phép và không phép.</p>

  @if ($absences === [])
    <p class="hr-empty hr-empty--ok mb-0"><span aria-hidden="true">&#9989;</span> Chưa có học sinh nào nghỉ nhiều trong học kỳ này.</p>
  @else
    <div class="hr-tablewrap" data-hr-more role="region" aria-label="Danh sách học sinh nghỉ nhiều" tabindex="0">
      <table class="table align-middle mb-0 hr-table">
        <caption class="visually-hidden">Học sinh nghỉ nhiều, em vắng nhiều tiết nhất xếp trước</caption>
        <thead>
          <tr>
            <th scope="col">Học sinh</th>
            <th scope="col" class="text-end">Buổi vắng</th>
            <th scope="col" class="text-end">Tiết vắng</th>
            <th scope="col" class="text-end">Đi muộn</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($absences as $abs)
            <tr data-search="{{ mb_strtolower($abs['student']->student_code.' '.$abs['student']->full_name) }}">
              <th scope="row">
                <span class="score-code">{{ $abs['student']->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $abs['student']->full_name }}</span>
                <a class="hr-profile ms-1" href="{{ route('teacher.homeroom.student', ['schoolClass' => $class, 'studentId' => $abs['student']->id, 'semester' => $semester->id]) }}" aria-label="Hồ sơ của {{ $abs['student']->full_name }}">Hồ sơ</a>
              </th>
              <td class="text-end" data-label="Buổi vắng">
                <span class="fw-semibold">{{ $abs['day_absent'] }}</span>
                <span class="small text-secondary d-block">có phép {{ $abs['day_excused'] }}, không phép {{ $abs['day_unexcused'] }}</span>
              </td>
              <td class="text-end" data-label="Tiết vắng">
                <span class="fw-semibold">{{ $abs['period_absent'] }}</span>
                <span class="small text-secondary d-block">có phép {{ $abs['period_excused'] }}, không phép {{ $abs['period_unexcused'] }}</span>
              </td>
              <td class="text-end" data-label="Đi muộn">{{ $abs['late'] }} lần</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <section class="tch-card h-100" aria-labelledby="h-dist">
      <h2 id="h-dist" class="h5 fw-bold mb-3">Phân bố kết quả học tập</h2>
      @foreach (\App\Enums\AcademicRating::cases() as $rating)
        @php
            $count = $summary['distribution'][$rating->value];
            $pct = $percent($count);
        @endphp
        <div class="mb-3">
          <div class="d-flex justify-content-between fw-semibold small mb-1">
            <span>{{ $rating->label() }}</span>
            <span>{{ $count }} học sinh · {{ $pct }}%</span>
          </div>
          <div class="progress prg-bar" role="progressbar" aria-label="{{ $rating->label() }}: {{ $count }} học sinh" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" style="height: .9rem;">
            <div class="prg-seg prg-seg--r{{ $loop->index }}" data-w="{{ $pct }}" style="width: {{ $pct }}%"></div>
          </div>
        </div>
      @endforeach
      @if ($summary['without_scores'] > 0)
        <p class="small text-secondary mb-0">Chưa xếp loại: {{ $summary['student_count'] - $rated }} em (chưa đủ 6 môn tính điểm có điểm đã công bố).</p>
      @endif
    </section>
  </div>

  <div class="col-lg-6">
    <section class="tch-card h-100" aria-labelledby="h-cmp">
      <h2 id="h-cmp" class="h5 fw-bold mb-3">Điểm trung bình lớp theo học kỳ</h2>
      @foreach ($comparison as $item)
        @php $avg = $item['average']; @endphp
        <div class="mb-3">
          <div class="d-flex justify-content-between fw-semibold small mb-1">
            <span>Học kỳ {{ $item['semester']->number }}</span>
            <span>{{ $avg === null ? 'Chưa có dữ liệu' : $vn($avg) }}</span>
          </div>
          <div class="progress prg-bar" role="progressbar" aria-label="Học kỳ {{ $item['semester']->number }}: {{ $avg === null ? 'chưa có dữ liệu' : $vn($avg) }}" aria-valuenow="{{ $avg === null ? 0 : (float) $avg }}" aria-valuemin="0" aria-valuemax="10" style="height: .9rem;">
            <div class="prg-seg prg-seg--blue" data-w="{{ $avg === null ? 0 : min(100, (float) $avg * 10) }}" style="width: {{ $avg === null ? 0 : min(100, (float) $avg * 10) }}%"></div>
          </div>
        </div>
      @endforeach
    </section>
  </div>
</div>

<section class="tch-card" aria-labelledby="h-alert">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 id="h-alert" class="h5 fw-bold mb-0">Học sinh cần quan tâm</h2>
    <span class="tch-meta-pill">{{ count($alerts) }} em</span>
  </div>

  @if ($alerts === [])
    <p class="hr-empty hr-empty--ok mb-0"><span aria-hidden="true">&#9989;</span> Chưa có học sinh nào cần quan tâm trong học kỳ này.</p>
  @else
    <div class="hr-tablewrap" data-hr-more role="region" aria-label="Danh sách học sinh cần quan tâm" tabindex="0">
      <table class="table align-middle mb-0 hr-table">
        <caption class="visually-hidden">Học sinh cần quan tâm, em nặng nhất xếp trước</caption>
        <thead>
          <tr>
            <th scope="col">Học sinh</th>
            <th scope="col">Lý do nặng nhất</th>
            <th scope="col" class="text-end">Số cảnh báo</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($alerts as $alert)
            <tr data-search="{{ mb_strtolower($alert['student']->student_code.' '.$alert['student']->full_name) }}">
              <th scope="row">
                <span class="score-code">{{ $alert['student']->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $alert['student']->full_name }}</span>
                <a class="hr-profile ms-1" href="{{ route('teacher.homeroom.student', ['schoolClass' => $class, 'studentId' => $alert['student']->id, 'semester' => $semester->id]) }}" aria-label="Hồ sơ của {{ $alert['student']->full_name }}">Hồ sơ</a>
              </th>
              <td data-label="Lý do nặng nhất">
                <span class="ds-badge hr-lv hr-lv--{{ $alert['top']->kind->level() }}">{{ $alert['top']->kind->label() }}</span>
                {{ $alert['top']->subjectName }} ({{ $vn($alert['top']->average) }}){{ $alert['top']->provisional ? '*' : '' }}
              </td>
              <td class="text-end" data-label="Số cảnh báo"><span class="hr-count hr-count--{{ $alert['count'] >= 4 ? 'high' : ($alert['count'] >= 2 ? 'mid' : 'low') }}">{{ $alert['count'] }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@push('scripts')
<script src="{{ asset('js/teacher-progress.js') }}" defer></script>
<script src="{{ asset('js/teacher-homeroom.js') }}" defer></script>
@endpush
@endsection

