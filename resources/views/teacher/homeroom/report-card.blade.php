@extends('layouts.teacher')

@section('title', 'Phiếu điểm '.$student->full_name)

@section('content')
<link rel="stylesheet" href="{{ asset('css/teacher-extra.css') }}">
@php
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
    $periodLabel = $isYear ? 'Cả năm' : 'Học kỳ '.$semester->number;
    $yearName = $class->academicYear?->name;
    $back = $isYear
        ? route('teacher.homeroom.scores', ['schoolClass' => $class, 'period' => 'year'])
        : route('teacher.homeroom.scores', ['schoolClass' => $class, 'semester' => $semester->id]);
    $query = fn (\App\Models\Semester $item): array => ['schoolClass' => $class, 'studentId' => $student->id, 'semester' => $item->id];
@endphp

<style>
  .rc-sheet { max-width: 800px; margin-inline: auto; }
  .rc-sheet table { width: 100%; }
  .rc-sheet th, .rc-sheet td { vertical-align: middle; }
  .rc-sheet .rc-num { text-align: center; white-space: nowrap; }
  .rc-sign { display: flex; justify-content: space-between; gap: 2rem; margin-top: 3rem; text-align: center; }
  @media print {
    header, nav, footer, .navbar, .no-print { display: none !important; }
    body { background: #fff !important; color: #000 !important; }
    .rc-sheet { max-width: none; box-shadow: none !important; border: 0 !important; }
  }
</style>

@include('teacher.homeroom._tabs', ['active' => 'scores'])

<div class="no-print d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <a class="tch-back-link" href="{{ $back }}">Về bảng điểm đầy đủ</a>
  <nav aria-label="Chọn kỳ của phiếu điểm">
    <ul class="nav nav-pills gap-1 mb-0">
      @foreach ($semesters as $item)
        @php $active = ! $isYear && $item->id === $semester->id; @endphp
        <li class="nav-item">
          <a class="nav-link @if ($active) active @endif" @if ($active) aria-current="page" @endif
             href="{{ route('teacher.homeroom.report-card', $query($item)) }}">Học kỳ {{ $item->number }}</a>
        </li>
      @endforeach
      <li class="nav-item">
        <a class="nav-link @if ($isYear) active @endif" @if ($isYear) aria-current="page" @endif
           href="{{ route('teacher.homeroom.report-card', ['schoolClass' => $class, 'studentId' => $student->id, 'period' => 'year']) }}">Cả năm</a>
      </li>
    </ul>
  </nav>
  <button type="button" class="btn btn-primary" onclick="window.print()">In phiếu điểm</button>
</div>

<article class="tch-card rc-sheet" aria-labelledby="rc-title">
  <h1 id="rc-title" class="h3 fw-bold text-center mb-1">PHIẾU ĐIỂM CÁ NHÂN</h1>
  <p class="text-center text-secondary mb-4">{{ $periodLabel }}@if ($yearName) · Năm học {{ $yearName }}@endif</p>

  <dl class="row mb-4">
    <dt class="col-sm-3">Họ và tên</dt>
    <dd class="col-sm-9 fw-semibold">{{ $student->full_name }}</dd>
    <dt class="col-sm-3">Mã học sinh</dt>
    <dd class="col-sm-9">{{ $student->student_code }}</dd>
    <dt class="col-sm-3">Lớp</dt>
    <dd class="col-sm-9">{{ $class->name }}</dd>
  </dl>

  @if ($row['cells'] === [] && $row['comments'] === [])
    <p class="text-secondary">Chưa có điểm đã công bố cho {{ mb_strtolower($periodLabel) }}.</p>
  @else
    <table class="table table-bordered mb-4">
      <caption class="visually-hidden">Điểm trung bình từng môn của {{ $student->full_name }}, {{ $periodLabel }}</caption>
      <thead>
        <tr>
          <th scope="col">Môn học</th>
          <th scope="col" class="rc-num">Điểm trung bình</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($subjects as $id => $name)
          @php $cell = $row['cells'][$id] ?? null; @endphp
          <tr>
            <th scope="row" class="fw-normal">{{ $name }}</th>
            <td class="rc-num">
              @if ($cell === null)
                —
              @else
                <strong>{{ $vn($cell['average']) }}</strong>{{ $cell['provisional'] ? '*' : '' }}
                @if ($cell['below']) <span class="ds-badge">Dưới 5,0</span> @endif
              @endif
            </td>
          </tr>
        @endforeach
        @foreach ($commentSubjects as $id => $name)
          @php $passed = $row['comments'][$id] ?? null; @endphp
          <tr>
            <th scope="row" class="fw-normal">{{ $name }} (môn nhận xét)</th>
            <td class="rc-num">{{ $passed === null ? 'Chưa có' : ($passed ? 'Đạt' : 'Chưa đạt') }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif

  <table class="table table-bordered mb-2">
    <tbody>
      <tr>
        <th scope="row" class="fw-semibold">Điểm trung bình các môn</th>
        <td class="rc-num fw-bold">{{ $vn($row['overall']) }}{{ $row['overall'] !== null && $row['provisional'] ? '*' : '' }}</td>
      </tr>
      <tr>
        <th scope="row" class="fw-semibold">Kết quả học tập</th>
        <td class="rc-num">{{ $row['rating'] === null ? 'Chưa xếp loại' : $row['rating']->label() }}{{ $row['rating'] !== null && $row['provisional'] ? '*' : '' }}</td>
      </tr>
      <tr>
        <th scope="row" class="fw-semibold">Kết quả rèn luyện</th>
        <td class="rc-num">{{ $conduct === null ? 'Chưa chốt' : $conduct['label'] }}</td>
      </tr>
    </tbody>
  </table>

  @if ($conduct !== null && $conduct['note'])
    <p class="mb-2"><span class="fw-semibold">Nhận xét:</span> {{ $conduct['note'] }}</p>
  @endif

  <p class="small text-secondary mb-0">Chỉ tính điểm đã công bố.@if ($row['provisional']) Dấu * là tạm tính (chưa đủ điểm).@endif Ngày in {{ $printedAt->format('d/m/Y') }}.</p>

  <div class="rc-sign">
    <div>Giáo viên chủ nhiệm<br><span class="small text-secondary">(Ký, ghi rõ họ tên)</span></div>
    <div>Phụ huynh<br><span class="small text-secondary">(Ký, ghi rõ họ tên)</span></div>
  </div>
</article>
@endsection

@push('scripts')
<script src="{{ asset('js/teacher-extra.js') }}" defer></script>
@endpush
