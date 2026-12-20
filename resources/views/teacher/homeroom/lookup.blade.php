@extends('layouts.teacher')

@section('title', 'Tra cứu lớp '.$class->name)

@section('content')
@php
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
    $count = count($rows);
    $keep = ['schoolClass' => $class];
    $currentConduct = $criteria->conduct;
    $baseQuery = $criteria->toQuery();
    $presetUrl = static function (string $key, mixed $value) use ($baseQuery, $class, $semester): string {
        $query = $baseQuery;
        if (($query[$key] ?? null) === $value) {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }

        return route('teacher.homeroom.lookup', ['schoolClass' => $class, 'semester' => $semester->id] + $query);
    };
    $presets = [
        ['Dưới mức đạt ít nhất một môn', 'below_any', 1, $criteria->belowAny],
        ['Có môn giảm điểm', 'declined', 1, $criteria->declined],
        ['Chưa đánh giá rèn luyện', 'conduct', 'none', $currentConduct === 'none'],
    ];
    $ratingRank = ['tot' => 3, 'kha' => 2, 'dat' => 1, 'chua_dat' => 0];
@endphp

@include('teacher.homeroom._tabs', ['active' => 'lookup'])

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
  <h2 id="h-filter" class="h5 fw-bold mb-2">Bộ lọc</h2>
  <div class="lk-presets" role="group" aria-label="Lọc nhanh">
    <span class="lk-presets-label">Lọc nhanh:</span>
    @foreach ($presets as [$label, $key, $value, $active])
      <a class="lk-preset @if ($active) is-on @endif" href="{{ $presetUrl($key, $value) }}" @if ($active) aria-pressed="true" @endif>{{ $label }}</a>
    @endforeach
  </div>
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
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-result" data-lk>
    <div class="tch-card-header">
      <h2 id="h-result" class="tch-card-header-title">Kết quả</h2>
      <span class="tch-meta-pill">{{ $count }} học sinh</span>
    </div>
    <div class="lk-tools">
      <input type="search" class="hr-search lk-search" data-lk-search placeholder="Tìm trong kết quả" aria-label="Tìm trong kết quả">
      @if ($count > 10) <span class="lk-hint">Cuộn trong bảng để xem đủ {{ $count }} em</span> @endif
      <button type="button" class="lk-csv" data-lk-csv>Tải bảng CSV</button>
    </div>
    <div class="lk-tablewrap" role="region" aria-label="Kết quả tra cứu" tabindex="0">
      <table class="table align-middle mb-0 lk-table" data-lk-table>
        <caption class="visually-hidden">Học sinh khớp bộ lọc, học kỳ {{ $semester->number }}, lớp {{ $class->name }}. Bấm tiêu đề cột để sắp xếp.</caption>
        <thead>
          <tr>
            <th scope="col" aria-sort="none"><button type="button" class="lk-sort" data-type="text">Học sinh</button></th>
            @if ($criteria->subjectId !== null) <th scope="col" aria-sort="none"><button type="button" class="lk-sort" data-type="num">{{ $subjects[$criteria->subjectId] ?? 'Môn' }}</button></th> @endif
            <th scope="col" aria-sort="none"><button type="button" class="lk-sort" data-type="num">ĐTB chung</button></th>
            <th scope="col" aria-sort="none"><button type="button" class="lk-sort" data-type="num">Kết quả học tập</button></th>
            <th scope="col" aria-sort="none"><button type="button" class="lk-sort" data-type="num">Rèn luyện</button></th>
            <th scope="col" aria-sort="none"><button type="button" class="lk-sort" data-type="num">Môn dưới mức đạt</button></th>
            <th scope="col" aria-sort="none"><button type="button" class="lk-sort" data-type="num">Môn giảm điểm</button></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            @php
                $student = $row['student'];
                $ratingKey = $row['rating']?->value;
                $conductKey = $row['conduct']?->value;
                $overall = $row['overall'];
                $tone = $overall === null ? 'none' : ((float) $overall >= 8 ? 'high' : ((float) $overall >= 5 ? 'mid' : 'low'));
            @endphp
            <tr data-search="{{ mb_strtolower($student->student_code.' '.$student->full_name) }}" style="--i: {{ min($loop->index, 12) }}">
              <th scope="row" data-v="{{ $student->student_code }}">
                <span class="score-code">{{ $student->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $student->full_name }}</span>
              </th>
              @if ($criteria->subjectId !== null) <td data-label="{{ $subjects[$criteria->subjectId] ?? 'Môn' }}" data-v="{{ $row['subject_average'] ?? -1 }}"><span class="lk-score">{{ $vn($row['subject_average']) }}</span></td> @endif
              <td data-label="ĐTB chung" data-v="{{ $overall ?? -1 }}"><span class="lk-score lk-score--{{ $tone }}">{{ $vn($overall) }}{{ $row['provisional'] ? '*' : '' }}</span></td>
              <td data-label="Kết quả học tập" data-v="{{ $ratingKey !== null ? $ratingRank[$ratingKey] : -1 }}"><span class="ds-badge cdt-lv cdt-lv--{{ $ratingKey ?? 'none' }}">{{ $row['rating']?->label() ?? 'Chưa xếp loại' }}</span></td>
              <td data-label="Rèn luyện" data-v="{{ $conductKey !== null ? $ratingRank[$conductKey] : -1 }}"><span class="ds-badge cdt-lv cdt-lv--{{ $conductKey ?? 'none' }}">{{ $row['conduct']?->label() ?? 'Chưa đánh giá' }}</span></td>
              <td data-label="Môn dưới mức đạt" data-v="{{ count($row['below']) }}">
                @if ($row['below'] === [])
                  —
                @else
                  <span class="lk-chips">@foreach ($row['below'] as $item)<span class="lk-chip">{{ $item }}</span>@endforeach</span>
                @endif
              </td>
              <td data-label="Môn giảm điểm" data-v="{{ $row['declines'] }}">@if ($row['declines'] > 0)<span class="lk-chip lk-chip--amber">{{ $row['declines'] }} môn</span>@else — @endif</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
  <p class="text-secondary small mb-3">Dấu * là có môn tạm tính (chưa đủ điểm).</p>
@endif
@push('scripts')
<script src="{{ asset('js/teacher-lookup.js') }}" defer></script>
@endpush
@endsection
