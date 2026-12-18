@extends('layouts.teacher')

@section('title', 'Rèn luyện lớp '.$class->name)

@section('content')
@php
    $levels = \App\Enums\ConductLevel::cases();
    $total = count($rows);
    $hasYear = collect($years)->filter()->isNotEmpty();
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Đánh giá rèn luyện lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill">Đã đánh giá <strong>{{ $rated }}/{{ $total }}</strong></span>
          <span class="tch-meta-pill">{{ $published ? 'Đã chốt' : 'Chưa chốt' }}</span>
          @if ($locked) <span class="tch-meta-pill">Học kỳ đã khóa điểm</span> @endif
        </div>
      </div>
    </div>
    <a class="tch-back-link" href="{{ route('teacher.homeroom.show', ['schoolClass' => $class, 'semester' => $semester->id]) }}">Về lớp chủ nhiệm</a>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route('teacher.homeroom.conduct', ['schoolClass' => $class, 'semester' => $item->id]) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>
</div>

@if (session('status'))
  <div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any())
  <div class="alert alert-danger" role="alert">
    @foreach ($errors->all() as $message) <div>{{ $message }}</div> @endforeach
  </div>
@endif

<p class="text-secondary small mb-3">
  Kết quả rèn luyện có 4 mức: Tốt, Khá, Đạt, Chưa đạt. Để trống nghĩa là chưa đánh giá.
  Học sinh và phụ huynh chỉ xem được sau khi bạn bấm "Chốt đánh giá"; đang chốt thì không sửa, muốn sửa phải bỏ chốt.
</p>

<div class="tch-meta-list mb-3" aria-label="Thống kê mức rèn luyện">
  @foreach ($levels as $level)
    <span class="tch-meta-pill">{{ $level->label() }} <strong>{{ $counts[$level->value] }}</strong></span>
  @endforeach
</div>

@if ($total === 0)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Lớp chưa có học sinh nào để đánh giá.</p>
  </div>
@else
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-conduct">
    <div class="tch-card-header">
      <h2 id="h-conduct" class="tch-card-header-title">Danh sách lớp</h2>
      <span class="tch-meta-pill">{{ $total }} học sinh</span>
    </div>

    @if ($editable)
      <form method="POST" action="{{ route('teacher.homeroom.conduct.store', $class) }}">
        @csrf
        <input type="hidden" name="semester" value="{{ $semester->id }}">
    @endif

    <div role="region" aria-label="Bảng đánh giá rèn luyện" tabindex="0" style="max-height: 36rem; overflow: auto;">
      <table class="table align-middle mb-0">
        <caption class="visually-hidden">Đánh giá rèn luyện học kỳ {{ $semester->number }}, lớp {{ $class->name }}</caption>
        <thead>
          <tr>
            <th scope="col">Học sinh</th>
            <th scope="col">Mức rèn luyện</th>
            <th scope="col">Ghi chú</th>
            @if ($hasYear) <th scope="col">Cả năm</th> @endif
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            @php
                $student = $row['student'];
                $rating = $row['rating'];
                $current = old('items.'.$student->id.'.level', $rating?->level->value ?? '');
                $note = old('items.'.$student->id.'.note', $rating?->note ?? '');
                $year = $years[$student->id] ?? null;
            @endphp
            <tr>
              <th scope="row">
                <span class="score-code">{{ $student->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $student->full_name }}</span>
              </th>
              <td>
                @if ($editable)
                  <select class="form-select form-select-sm" name="items[{{ $student->id }}][level]" aria-label="Mức rèn luyện của {{ $student->full_name }}">
                    <option value="" @selected($current === '')>Chưa đánh giá</option>
                    @foreach ($levels as $level)
                      <option value="{{ $level->value }}" @selected($current === $level->value)>{{ $level->label() }}</option>
                    @endforeach
                  </select>
                @else
                  <span class="ds-badge">{{ $rating?->level->label() ?? 'Chưa đánh giá' }}</span>
                @endif
              </td>
              <td>
                @if ($editable)
                  <input class="form-control form-control-sm" type="text" name="items[{{ $student->id }}][note]" maxlength="255"
                         value="{{ $note }}" aria-label="Ghi chú của {{ $student->full_name }}">
                @else
                  {{ $rating?->note ?? '' }}
                @endif
              </td>
              @if ($hasYear)
                <td>{{ $year?->label() ?? '—' }}</td>
              @endif
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @if ($editable)
        <div class="p-3 border-top">
          <button class="btn btn-primary" type="submit">Lưu đánh giá</button>
        </div>
      </form>
    @endif
  </section>

  @if ($hasYear)
    <p class="text-secondary small mb-3">Cột "Cả năm" chỉ hiện khi em có đủ đánh giá hai học kỳ; học kỳ II quyết định.</p>
  @endif

  @unless ($locked)
    <section class="tch-card" aria-labelledby="h-publish">
      <h2 id="h-publish" class="h5 fw-bold mb-2">Chốt đánh giá</h2>
      @if ($published)
        <p class="text-secondary mb-3">Đánh giá đã chốt, học sinh và phụ huynh đang xem được. Bỏ chốt để sửa lại.</p>
        <form method="POST" action="{{ route('teacher.homeroom.conduct.unpublish', $class) }}">
          @csrf
          <input type="hidden" name="semester" value="{{ $semester->id }}">
          <button class="btn btn-outline-primary" type="submit">Bỏ chốt</button>
        </form>
      @else
        <p class="text-secondary mb-3">Cần đánh giá đủ cả lớp. Hãy bấm "Lưu đánh giá" trước rồi mới chốt.</p>
        <form method="POST" action="{{ route('teacher.homeroom.conduct.publish', $class) }}">
          @csrf
          <input type="hidden" name="semester" value="{{ $semester->id }}">
          <button class="btn btn-primary" type="submit">Chốt đánh giá</button>
        </form>
      @endif
    </section>
  @endunless
@endif
@endsection
