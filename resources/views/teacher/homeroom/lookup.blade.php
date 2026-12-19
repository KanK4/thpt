@extends('layouts.teacher')

@section('title', 'Tra cứu lớp '.$class->name)

@section('content')
@php
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
    $count = count($rows);
    $keep = ['schoolClass' => $class];
    $currentConduct = $criteria->conduct;
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Tra cứu học sinh lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill">Khớp <strong>{{ $count }}/{{ $total }}</strong> học sinh</span>
        </div>
      </div>
    </div>
    <a class="tch-back-link" href="{{ route('teacher.homeroom.show', ['schoolClass' => $class, 'semester' => $semester->id]) }}">Về lớp chủ nhiệm</a>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route('teacher.homeroom.lookup', ['schoolClass' => $class, 'semester' => $item->id] + $criteria->toQuery()) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>
</div>

<p class="text-secondary small mb-3">Chỉ tính điểm đã công bố của học kỳ đang xem. Các điều kiện kết hợp bằng "và".</p>

<section class="tch-card mb-3" aria-labelledby="h-ask">
  <h2 id="h-ask" class="h5 fw-bold mb-2">Hỏi bằng câu thường</h2>
  @if ($aiEnabled)
    <form method="POST" action="{{ route('teacher.homeroom.lookup.ask', $class) }}">
      @csrf
      <input type="hidden" name="semester" value="{{ $semester->id }}">
      <label class="form-label" for="question">Ví dụ: "em nào Toán dưới 5 mà rèn luyện Tốt"</label>
      <div class="d-flex flex-wrap gap-2">
        <input class="form-control flex-grow-1" style="min-width: 16rem; width: auto;" type="text" id="question" name="question"
               maxlength="{{ $maxQuestion }}" value="{{ old('question') }}" required>
        <button class="btn btn-primary" type="submit">Hỏi AI</button>
      </div>
      <p class="small text-secondary mt-2 mb-0">
        AI chỉ đổi câu hỏi thành bộ lọc bên dưới, không xem điểm hay tên học sinh. Đừng nhập họ tên học sinh vào câu hỏi.
        Kết quả lấy từ bộ lọc, bạn kiểm lại và sửa được.
      </p>
    </form>
  @else
    <p class="text-secondary mb-0">Trợ lý AI đang tắt, hãy dùng bộ lọc bên dưới.</p>
  @endif
</section>

<section class="tch-card mb-3" aria-labelledby="h-filter">
  <h2 id="h-filter" class="h5 fw-bold mb-3">Bộ lọc</h2>
  <form method="GET" action="{{ route('teacher.homeroom.lookup', $class) }}">
    <input type="hidden" name="semester" value="{{ $semester->id }}">
    <div class="row g-3">
      <div class="col-12 col-md-4">
        <label class="form-label" for="f-subject">Môn</label>
        <select class="form-select" id="f-subject" name="subject">
          <option value="">Không lọc theo môn</option>
          @foreach ($subjects as $id => $name)
            <option value="{{ $id }}" @selected($criteria->subjectId === (int) $id)>{{ $name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label" for="f-op">Điều kiện</label>
        <select class="form-select" id="f-op" name="op">
          <option value="lt" @selected($criteria->op !== 'gte')>Dưới</option>
          <option value="gte" @selected($criteria->op === 'gte')>Từ ... trở lên</option>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label class="form-label" for="f-value">Điểm</label>
        <input class="form-control" type="text" inputmode="decimal" id="f-value" name="value" maxlength="5"
               value="{{ $criteria->valueText() }}" placeholder="5,0">
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label" for="f-rating">Kết quả học tập</label>
        <select class="form-select" id="f-rating" name="rating">
          <option value="">Tất cả</option>
          @foreach (\App\Enums\AcademicRating::cases() as $level)
            <option value="{{ $level->value }}" @selected($criteria->rating === $level)>{{ $level->label() }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label class="form-label" for="f-conduct">Rèn luyện</label>
        <select class="form-select" id="f-conduct" name="conduct">
          <option value="">Tất cả</option>
          @foreach (\App\Enums\ConductLevel::cases() as $level)
            <option value="{{ $level->value }}" @selected($currentConduct === $level->value)>{{ $level->label() }}</option>
          @endforeach
          <option value="none" @selected($currentConduct === 'none')>Chưa đánh giá</option>
        </select>
      </div>
      <div class="col-12 col-md-6 d-flex flex-column justify-content-end gap-1">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="f-below" name="below_any" value="1" @checked($criteria->belowAny)>
          <label class="form-check-label" for="f-below">Có ít nhất một môn dưới mức đạt</label>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="f-declined" name="declined" value="1" @checked($criteria->declined)>
          <label class="form-check-label" for="f-declined">Có môn giảm điểm so với học kỳ trước</label>
        </div>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
      <button class="btn btn-primary" type="submit">Lọc</button>
      <a class="btn btn-outline-secondary" href="{{ route('teacher.homeroom.lookup', ['schoolClass' => $class, 'semester' => $semester->id]) }}">Xóa bộ lọc</a>
    </div>
    <p class="small text-secondary mt-2 mb-0">Điều kiện theo môn cần có đủ môn, "Dưới" hoặc "Từ", và điểm (0 đến 10).</p>
  </form>
</section>

@if ($conditions !== [])
  <div class="tch-meta-list mb-3" aria-label="Điều kiện đang lọc">
    <span class="small fw-semibold text-secondary align-self-center">Điều kiện đang lọc:</span>
    @foreach ($conditions as $text)
      <span class="tch-meta-pill">{{ $text }}</span>
    @endforeach
  </div>
@endif

@if ($total === 0)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Lớp chưa có học sinh nào.</p>
  </div>
@elseif ($count === 0)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Không có học sinh nào khớp bộ lọc.</p>
  </div>
@else
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-result">
    <div class="tch-card-header">
      <h2 id="h-result" class="tch-card-header-title">Kết quả</h2>
      <span class="tch-meta-pill">{{ $count }} học sinh</span>
    </div>
    <div role="region" aria-label="Kết quả tra cứu" tabindex="0" style="max-height: 36rem; overflow: auto;">
      <table class="table align-middle mb-0">
        <caption class="visually-hidden">Học sinh khớp bộ lọc, học kỳ {{ $semester->number }}, lớp {{ $class->name }}</caption>
        <thead>
          <tr>
            <th scope="col">Học sinh</th>
            @if ($criteria->subjectId !== null) <th scope="col">{{ $subjects[$criteria->subjectId] ?? 'Môn' }}</th> @endif
            <th scope="col">ĐTB chung</th>
            <th scope="col">Kết quả học tập</th>
            <th scope="col">Rèn luyện</th>
            <th scope="col">Môn dưới mức đạt</th>
            <th scope="col">Môn giảm điểm</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            @php $student = $row['student']; @endphp
            <tr>
              <th scope="row">
                <span class="score-code">{{ $student->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $student->full_name }}</span>
              </th>
              @if ($criteria->subjectId !== null) <td>{{ $vn($row['subject_average']) }}</td> @endif
              <td>{{ $vn($row['overall']) }}{{ $row['provisional'] ? '*' : '' }}</td>
              <td>{{ $row['rating']?->label() ?? 'Chưa xếp loại' }}</td>
              <td>{{ $row['conduct']?->label() ?? 'Chưa đánh giá' }}</td>
              <td>{{ $row['below'] === [] ? '—' : implode(', ', $row['below']) }}</td>
              <td>{{ $row['declines'] > 0 ? $row['declines'].' môn' : '—' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
  <p class="text-secondary small mb-3">Dấu * là có môn tạm tính (chưa đủ điểm).</p>
@endif
@endsection
