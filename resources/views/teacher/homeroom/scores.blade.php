@extends('layouts.teacher')

@section('title', 'Bảng điểm đầy đủ lớp '.$class->name)

@section('content')
<link rel="stylesheet" href="{{ asset('css/teacher-extra.css') }}">
@php
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
    $shownSubjects = $subjectId === 0 ? $subjects : array_intersect_key($subjects, [$subjectId => true]);
    $shownComments = $subjectId === 0 ? $commentSubjects : array_intersect_key($commentSubjects, [$subjectId => true]);
    $filter = $subjectId === 0 ? [] : ['subject' => $subjectId];
@endphp

<style>
  .hr-matrix { max-height: 70vh; overflow: auto; }
  .hr-matrix table { border-collapse: separate; border-spacing: 0; }
  .hr-matrix th, .hr-matrix td { white-space: nowrap; text-align: center; padding-inline: .75rem; }
  .hr-matrix thead th { position: sticky; top: 0; z-index: 2; background: var(--bs-body-bg); white-space: normal; min-width: 4.6rem; max-width: 7.5rem; line-height: 1.25; vertical-align: middle; }
  .hr-matrix .hr-name { position: sticky; left: 0; z-index: 1; text-align: left; background: var(--bs-body-bg); }
  .hr-matrix thead .hr-name { z-index: 3; }
  .hr-matrix td.hr-low { background: var(--bs-danger-bg-subtle); color: var(--bs-danger-text-emphasis); font-weight: 700; }
  .hr-low small { display: block; font-size: .7rem; font-weight: 600; }
</style>

@include('teacher.homeroom._tabs', ['active' => 'scores'])

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Bảng điểm đầy đủ lớp {{ $class->name }}</h1>
        <a class="tch-back-link" href="{{ route('teacher.homeroom.show', ['schoolClass' => $class, 'semester' => $semester->id]) }}">Về tổng quan lớp</a>
      </div>
    </div>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          @php $active = ! $isYear && $item->id === $semester->id; @endphp
          <li class="nav-item">
            <a class="nav-link @if ($active) active @endif" @if ($active) aria-current="page" @endif
               href="{{ route('teacher.homeroom.scores', ['schoolClass' => $class, 'semester' => $item->id] + $filter) }}">Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
        <li class="nav-item">
          <a class="nav-link @if ($isYear) active @endif" @if ($isYear) aria-current="page" @endif
             href="{{ route('teacher.homeroom.scores', ['schoolClass' => $class, 'period' => 'year'] + $filter) }}">Cả năm</a>
        </li>
      </ul>
    </nav>
  </div>

  <form method="get" action="{{ route('teacher.homeroom.scores', $class) }}" class="d-flex flex-wrap align-items-end gap-2 mt-3">
    @if ($isYear)
      <input type="hidden" name="period" value="year">
    @else
      <input type="hidden" name="semester" value="{{ $semester->id }}">
    @endif
    <div>
      <label for="subject" class="form-label small fw-semibold mb-1">Môn học</label>
      <select id="subject" name="subject" class="form-select">
        <option value="0">Tất cả môn</option>
        @foreach ($subjects + $commentSubjects as $id => $name)
          <option value="{{ $id }}" @selected($id === $subjectId)>{{ $name }}</option>
        @endforeach
      </select>
    </div>
    <button type="submit" class="btn btn-outline-primary">Lọc</button>
    <a class="btn btn-outline-secondary" href="{{ route('teacher.homeroom.scores.export', ['schoolClass' => $class] + ($isYear ? ['period' => 'year'] : ['semester' => $semester->id]) + $filter) }}">Tải CSV</a>
    <a class="btn btn-outline-secondary" href="{{ route('teacher.homeroom.scores.export-xlsx', ['schoolClass' => $class] + ($isYear ? ['period' => 'year'] : ['semester' => $semester->id]) + $filter) }}">Tải Excel</a>
  </form>
</div>

<p class="text-secondary small mb-3">
  Chỉ tính điểm đã công bố. Dấu * là tạm tính (chưa đủ điểm).
  @if ($isYear) Cả năm = (HK1 + 2 × HK2) / 3, môn chưa đủ hai học kỳ để trống. @endif
</p>

<section class="tch-card" aria-label="Ma trận điểm">
  @if ($subjects === [] && $commentSubjects === [])
    <p class="text-secondary mb-0">Chưa có điểm đã công bố cho giai đoạn này.</p>
  @else
    <div class="hr-matrix" role="region" aria-label="Bảng điểm, cuộn ngang để xem thêm môn" tabindex="0">
      <table class="table align-middle mb-0">
        <caption class="visually-hidden">Điểm trung bình từng môn của học sinh lớp {{ $class->name }}</caption>
        <thead>
          <tr>
            <th scope="col" class="hr-name">Học sinh</th>
            @foreach ($shownSubjects as $name)
              <th scope="col">{{ $name }}</th>
            @endforeach
            @foreach ($shownComments as $name)
              <th scope="col">{{ $name }}</th>
            @endforeach
            <th scope="col">ĐTB chung</th>
            <th scope="col">Xếp loại</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>
              <th scope="row" class="hr-name">
                <span class="score-code">{{ $row['student']->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $row['student']->full_name }}</span>
                <a class="small ms-1" href="{{ route('teacher.homeroom.report-card', ['schoolClass' => $class, 'studentId' => $row['student']->id] + ($isYear ? ['period' => 'year'] : ['semester' => $semester->id])) }}" aria-label="Phiếu điểm của {{ $row['student']->full_name }}">Phiếu điểm</a>
              </th>
              @foreach ($shownSubjects as $id => $name)
                @php $cell = $row['cells'][$id] ?? null; @endphp
                @if ($cell === null)
                  <td class="text-secondary">—</td>
                @else
                  <td class="@if ($cell['below']) hr-low @endif">
                    {{ $vn($cell['average']) }}{{ $cell['provisional'] ? '*' : '' }}
                    @if ($cell['below'])
                      <small>Dưới 5,0</small>
                    @endif
                  </td>
                @endif
              @endforeach
              @foreach ($shownComments as $id => $name)
                @php $passed = $row['comments'][$id] ?? null; @endphp
                <td class="@if ($passed === false) hr-low @endif">{{ $passed === null ? 'Chưa có' : ($passed ? 'Đạt' : 'Chưa đạt') }}</td>
              @endforeach
              <td class="fw-bold">{{ $vn($row['overall']) }}{{ $row['overall'] !== null && $row['provisional'] ? '*' : '' }}</td>
              <td>
                @if ($row['rating'] === null)
                  <span class="text-secondary">Chưa xếp loại</span>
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
<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <section class="tch-card h-100" aria-labelledby="h-honor">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 id="h-honor" class="h5 fw-bold mb-0">Danh sách khen thưởng</h2>
        <span class="tch-meta-pill">{{ count($honors) }} em</span>
      </div>
      <p class="small text-secondary">Đủ điều kiện về học tập: kết quả học tập từ mức {{ $honorRating->label() }}, đủ điểm đã công bố. Điều kiện rèn luyện sẽ xét khi có đánh giá rèn luyện.</p>

      @if ($honors === [])
        <p class="text-secondary mb-0">Chưa có học sinh nào đủ điều kiện.</p>
      @else
        <div role="region" aria-label="Danh sách học sinh đủ điều kiện khen thưởng" tabindex="0" style="max-height: 20rem; overflow: auto;">
          <ul class="list-unstyled mb-0">
            @foreach ($honors as $item)
              <li class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom">
                <span>
                  <span class="score-code">{{ $item['student']->student_code }}</span>
                  <span class="fw-semibold ms-1">{{ $item['student']->full_name }}</span>
                </span>
                <span class="text-nowrap">
                  <span class="ds-badge">{{ $item['rating']->label() }}</span>
                  <span class="fw-semibold ms-1">ĐTB {{ $vn($item['overall']) }}</span>
                </span>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    </section>
  </div>

  <div class="col-lg-6">
    <section class="tch-card h-100" aria-labelledby="h-retake">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h2 id="h-retake" class="h5 fw-bold mb-0">Diện thi lại hoặc rèn luyện hè</h2>
        <span class="tch-meta-pill">{{ count($retake) }} em</span>
      </div>
      <p class="small text-secondary">Học sinh có kết quả học tập Chưa đạt. Danh sách chính thức xem ở tab "Cả năm"; theo từng học kỳ chỉ để cảnh báo sớm. Dấu * là có môn tạm tính.</p>

      @if ($retake === [])
        <p class="text-secondary mb-0">Chưa có học sinh nào thuộc diện này.</p>
      @else
        <div role="region" aria-label="Danh sách học sinh thi lại hoặc rèn luyện hè" tabindex="0" style="max-height: 20rem; overflow: auto;">
          <ul class="list-unstyled mb-0">
            @foreach ($retake as $item)
              <li class="py-2 border-bottom">
                <span class="score-code">{{ $item['student']->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $item['student']->full_name }}</span>{{ $item['provisional'] ? '*' : '' }}
                <div class="small text-secondary">
                  @if ($item['subjects'] === [])
                    Không có môn dưới 5,0 (xếp Chưa đạt do thiếu số môn hoặc môn nhận xét).
                  @else
                    Môn cần xem lại: {{ implode(', ', $item['subjects']) }}
                  @endif
                </div>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    </section>
  </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/teacher-extra.js') }}" defer></script>
@endpush
