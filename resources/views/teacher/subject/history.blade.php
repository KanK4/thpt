@extends('layouts.teacher')

@section('title', 'Lịch sử sửa điểm '.$subject->name.' lớp '.$class->name)

@section('content')
@php
    $rows = $data['rows'];
    $totalAll = array_sum($data['counts']);
    $commented = $subject->type === \App\Enums\SubjectType::Commented;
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
        <h1 class="h3 fw-bold mb-1">Lịch sử sửa điểm · {{ $subject->name }} · lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill"><strong>{{ $totalAll }}</strong> lần thay đổi</span>
        </div>
      </div>
    </div>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route('teacher.subject.history', ['assignment' => $assignment, 'semester' => $item->id]) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>

  <form class="d-flex flex-wrap align-items-end gap-2 mt-3" method="GET" action="{{ route('teacher.subject.history', $assignment) }}">
    <input type="hidden" name="semester" value="{{ $semester->id }}">
    <div>
      <label class="form-label fw-semibold small mb-1" for="h-action">Hành động</label>
      <select class="form-select" id="h-action" name="action">
        <option value="">Tất cả ({{ $totalAll }})</option>
        @foreach ($actions as $item)
          <option value="{{ $item->value }}" @selected($action === $item)>{{ $item->label() }} ({{ $data['counts'][$item->value] ?? 0 }})</option>
        @endforeach
      </select>
    </div>
    <button class="btn btn-outline-primary" type="submit">Lọc</button>
    @if ($action !== null)
      <a class="btn btn-outline-secondary" href="{{ route('teacher.subject.history', ['assignment' => $assignment, 'semester' => $semester->id]) }}">Bỏ lọc</a>
    @endif
  </form>
</div>

<p class="text-secondary small mb-3">
  Ghi lại mọi lần nhập, sửa, xóa, công bố và thu hồi điểm môn {{ $subject->name }} của lớp {{ $class->name }}, kể cả điểm nháp. Mới nhất xếp trước.
  Điểm đã xóa không còn biết thuộc cột nào nên chỉ ghi "Điểm đã xóa".
</p>

@if ($commented)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Môn nhận xét không có điểm số nên không có lịch sử sửa điểm.</p>
  </div>
@elseif ($rows === [])
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">{{ $action === null ? 'Chưa có thay đổi điểm nào trong học kỳ này.' : 'Không có thay đổi nào khớp bộ lọc.' }}</p>
  </div>
@else
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-hist">
    <div class="tch-card-header">
      <h2 id="h-hist" class="tch-card-header-title"><span>Các lần thay đổi</span></h2>
      <span class="tch-meta-pill">{{ $data['total'] }} lần</span>
    </div>
    <div class="table-responsive" role="region" aria-label="Lịch sử sửa điểm" tabindex="0" style="max-height: 40rem; overflow: auto;">
      <table class="table align-middle mb-0">
        <caption class="visually-hidden">Lịch sử sửa điểm môn {{ $subject->name }} lớp {{ $class->name }} học kỳ {{ $semester->number }}</caption>
        <thead>
          <tr>
            <th scope="col">Thời gian</th>
            <th scope="col">Học sinh</th>
            <th scope="col">Cột điểm</th>
            <th scope="col">Hành động</th>
            <th scope="col" class="text-end">Điểm</th>
            <th scope="col">Người thực hiện</th>
            <th scope="col">Lý do</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>
              <td class="text-nowrap">{{ $row['at'] }}</td>
              <th scope="row">
                <span class="score-code">{{ $row['student_code'] }}</span>
                <a class="ms-1" href="{{ route('teacher.subject.student', ['assignment' => $assignment, 'studentId' => $row['student_id'], 'semester' => $semester->id]) }}">{{ $row['student_name'] }}</a>
              </th>
              <td>{{ $row['column'] ?? 'Điểm đã xóa' }}</td>
              <td><span class="ds-badge">{{ $row['action'] }}</span></td>
              <td class="text-end text-nowrap">{{ $row['change'] }}</td>
              <td>{{ $row['actor'] ?? '—' }}</td>
              <td>{{ $row['reason'] ?? '' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  @if ($data['limited'])
    <p class="small text-secondary">Chỉ hiện {{ $limit }} lần gần nhất trong {{ $data['total'] }} lần. Dùng bộ lọc hành động để thu hẹp.</p>
  @endif
@endif
@endsection
