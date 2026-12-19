@extends('layouts.teacher')

@section('title', 'Nhận xét học bạ lớp '.$class->name)

@section('content')
@php
    $total = count($rows);
    $suggested = array_map('intval', (array) session('suggested', []));
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Nhận xét học bạ lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill">Đã có nhận xét <strong>{{ $written }}/{{ $total }}</strong></span>
          @if (! $editable) <span class="tch-meta-pill">Học kỳ đã khóa điểm</span> @endif
        </div>
      </div>
    </div>
    <a class="tch-back-link" href="{{ route('teacher.homeroom.show', ['schoolClass' => $class, 'semester' => $semester->id]) }}">Về lớp chủ nhiệm</a>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route('teacher.homeroom.comments', ['schoolClass' => $class, 'semester' => $item->id]) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>
</div>

<p class="text-secondary small mb-3">
  Nhận xét học bạ chung của giáo viên chủ nhiệm, mỗi học sinh một nhận xét cho mỗi học kỳ (tối đa {{ $maxLength }} ký tự). Để trống rồi lưu là xóa nhận xét.
  @if ($aiEnabled && $editable)
    Nút "Gợi ý" nhờ Trợ lý AI viết nháp từ điểm đã công bố; số liệu gửi đi là ẩn danh, không có họ tên hay mã học sinh.
    Gợi ý chỉ điền vào ô, <strong>chưa lưu</strong>: bạn đọc, sửa rồi bấm "Lưu nhận xét".
  @elseif (! $aiEnabled)
    Trợ lý AI đang tắt, bạn vẫn nhập nhận xét bằng tay được.
  @endif
</p>

@if ($total === 0)
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Lớp chưa có học sinh nào.</p>
  </div>
@else
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-comments">
    <div class="tch-card-header">
      <h2 id="h-comments" class="tch-card-header-title">Danh sách lớp</h2>
      <span class="tch-meta-pill">{{ $total }} học sinh</span>
    </div>

    @if ($editable)
      <form method="POST" action="{{ route('teacher.homeroom.comments.store', $class) }}">
        @csrf
        <input type="hidden" name="semester" value="{{ $semester->id }}">

        <div class="p-3 border-bottom d-flex flex-wrap gap-2">
          <button class="btn btn-primary" type="submit">Lưu nhận xét</button>
          @if ($aiEnabled)
            <button class="btn btn-outline-primary" type="submit" name="mode" value="empty"
                    formaction="{{ route('teacher.homeroom.comments.suggest', $class) }}">Gợi ý cho {{ $maxPerCall }} em còn trống</button>
          @endif
        </div>
    @endif

    <div role="region" aria-label="Danh sách nhận xét học bạ" tabindex="0" style="max-height: 40rem; overflow: auto;">
      <table class="table align-middle mb-0">
        <caption class="visually-hidden">Nhận xét học bạ học kỳ {{ $semester->number }}, lớp {{ $class->name }}</caption>
        <thead>
          <tr>
            <th scope="col">Học sinh</th>
            <th scope="col">Nhận xét</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            @php
                $student = $row['student'];
                $comment = $row['comment'];
                $value = old('items.'.$student->id, $comment?->content ?? '');
                $isSuggested = in_array((int) $student->id, $suggested, true);
            @endphp
            <tr>
              <th scope="row" style="min-width: 12rem;">
                <span class="score-code">{{ $student->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $student->full_name }}</span>
              </th>
              <td style="min-width: 22rem;">
                @if ($editable)
                  <textarea class="form-control form-control-sm" rows="3" maxlength="{{ $maxLength }}"
                            name="items[{{ $student->id }}]"
                            aria-label="Nhận xét học bạ của {{ $student->full_name }}">{{ $value }}</textarea>
                  <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                    @if ($isSuggested)
                      <span class="ds-badge">AI gợi ý, chưa lưu</span>
                    @endif
                    @if ($aiEnabled)
                      @if (isset($eligible[$student->id]))
                        <button class="btn btn-sm btn-outline-secondary" type="submit" name="only" value="{{ $student->id }}"
                                formaction="{{ route('teacher.homeroom.comments.suggest', $class) }}"
                                aria-label="Nhờ AI gợi ý nhận xét cho {{ $student->full_name }}">Gợi ý</button>
                      @else
                        <span class="small text-secondary">Chưa có điểm đã công bố, chưa gợi ý được</span>
                      @endif
                    @endif
                  </div>
                @else
                  {{ $comment?->content ?? '—' }}
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    @if ($editable)
        <div class="p-3 border-top">
          <button class="btn btn-primary" type="submit">Lưu nhận xét</button>
        </div>
      </form>
    @endif
  </section>
@endif
@endsection
