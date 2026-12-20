@extends('layouts.teacher')

@section('title', 'Nhận xét '.$subject->name.' lớp '.$class->name)

@section('content')
@php
    $total = count($rows);
    $suggested = array_map('intval', (array) session('suggested', []));
@endphp

<div class="tch-sheet-header-card">
  <div class="tch-sheet-top-bar">
    <a class="tch-back-link" href="{{ route('teacher.scores.index') }}">&larr; Danh sách lớp và môn</a>
  </div>

  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Nhận xét môn {{ $subject->name }} · lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          <span class="tch-meta-pill">Đã có nhận xét <strong>{{ $written }}/{{ $total }}</strong></span>
          @if (! $editable) <span class="tch-meta-pill">Học kỳ đã khóa điểm</span> @endif
        </div>
      </div>
    </div>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route('teacher.subject.comments', ['assignment' => $assignment, 'semester' => $item->id]) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>
</div>

<p class="text-secondary small mb-3">
  Nhận xét môn {{ $subject->name }} của giáo viên bộ môn, mỗi học sinh một nhận xét cho mỗi học kỳ (tối đa {{ $maxLength }} ký tự). Để trống rồi lưu là xóa nhận xét.
  @if ($aiEnabled && $editable)
    Nút "Gợi ý" nhờ Trợ lý AI viết nháp từ kết quả đã công bố của môn này; số liệu gửi đi là ẩn danh, không có họ tên hay mã học sinh.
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
  <section class="tch-card tch-card-flush mb-3 cmt-card" aria-labelledby="h-comments" data-cmt data-max="{{ $maxLength }}">
    <div class="tch-card-header">
      <h2 id="h-comments" class="tch-card-header-title">Danh sách lớp</h2>
      <span class="tch-meta-pill">{{ $total }} học sinh</span>
    </div>

    @if ($editable)
      <form method="POST" action="{{ route('teacher.subject.comments.store', $assignment) }}" data-cmt-form>
        @csrf
        <input type="hidden" name="semester" value="{{ $semester->id }}">

        <div class="cmt-toolbar">
          <div class="cmt-progress" aria-live="polite">
            <div class="cmt-progress-text"><strong data-cmt-filled>{{ $written }}</strong>/{{ $total }} học sinh đã có nhận xét <span class="cmt-dirty" data-cmt-dirty hidden>· chưa lưu</span></div>
            <div class="cmt-progress-bar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $written }}"><span data-cmt-bar style="width: {{ $total ? round($written / $total * 100) : 0 }}%"></span></div>
          </div>
          <div class="cmt-filter" role="group" aria-label="Lọc danh sách">
            <button type="button" class="cmt-chip is-active" data-cmt-filter="all">Tất cả</button>
            <button type="button" class="cmt-chip" data-cmt-filter="empty">Còn trống</button>
            <button type="button" class="cmt-chip" data-cmt-filter="filled">Đã viết</button>
          </div>
          <div class="cmt-actions">
            @if ($aiEnabled)
              <button class="btn btn-outline-primary" type="submit" name="mode" value="empty"
                      formaction="{{ route('teacher.subject.comments.suggest', $assignment) }}">&#10024; Gợi ý cho {{ $maxPerCall }} em còn trống</button>
            @endif
            <button class="btn btn-primary" type="submit">Lưu nhận xét</button>
          </div>
        </div>
    @endif

    <div class="cmt-list" role="list" aria-label="Danh sách nhận xét môn">
      @foreach ($rows as $row)
        @php
            $student = $row['student'];
            $comment = $row['comment'];
            $value = old('items.'.$student->id, $comment?->content ?? '');
            $isSuggested = in_array((int) $student->id, $suggested, true);
        @endphp
        <article class="cmt-item @if (trim($value) !== '') is-filled @endif" role="listitem" data-cmt-item>
          <div class="cmt-student">
            <span class="score-code">{{ $student->student_code }}</span>
            <span class="cmt-name">{{ $student->full_name }}</span>
          </div>
          <div class="cmt-field">
            @if ($editable)
              <textarea class="form-control" rows="2" maxlength="{{ $maxLength }}"
                        name="items[{{ $student->id }}]" placeholder="Nhập nhận xét cho {{ $student->full_name }}…"
                        data-cmt-text data-saved="{{ $comment?->content ?? '' }}"
                        aria-label="Nhận xét môn {{ $subject->name }} của {{ $student->full_name }}">{{ $value }}</textarea>
              <div class="cmt-meta">
                <span class="cmt-count" data-cmt-count aria-hidden="true">0/{{ $maxLength }}</span>
                @if ($isSuggested)
                  <span class="ds-badge">AI gợi ý, chưa lưu</span>
                @endif
                <span class="cmt-state cmt-state--del" data-cmt-state hidden>Sẽ bị xóa khi bấm "Lưu nhận xét"</span>
                <div class="cmt-tools">
                  <button type="button" class="cmt-tool" data-cmt-edit aria-label="Sửa nhận xét của {{ $student->full_name }}">&#9998; Sửa</button>
                  <button type="button" class="cmt-tool cmt-tool--danger" data-cmt-delete aria-label="Xóa nhận xét của {{ $student->full_name }}">&#128465; Xóa</button>
                  <button type="button" class="cmt-tool" data-cmt-undo hidden aria-label="Hoàn tác nhận xét của {{ $student->full_name }}">&#8630; Hoàn tác</button>
                @if ($aiEnabled)
                  @if (isset($eligible[$student->id]))
                    <button class="cmt-ai" type="submit" name="only" value="{{ $student->id }}"
                            formaction="{{ route('teacher.subject.comments.suggest', $assignment) }}"
                            aria-label="Nhờ AI gợi ý nhận xét môn cho {{ $student->full_name }}">&#10024; Gợi ý</button>
                  @else
                    <span class="small text-secondary">Chưa có kết quả đã công bố, chưa gợi ý được</span>
                  @endif
                @endif
                </div>
              </div>
            @else
              <p class="cmt-readonly">{{ $comment?->content ?? '—' }}</p>
            @endif
          </div>
        </article>
      @endforeach
      <p class="cmt-none" data-cmt-none hidden>Không có học sinh nào trong mục này.</p>
    </div>

    @if ($editable)
        <div class="cmt-savebar">
          <span class="cmt-savebar-hint">Mẹo: nhấn <kbd>Ctrl</kbd>+<kbd>S</kbd> để lưu nhanh</span>
          <button class="btn btn-primary" type="submit">Lưu nhận xét</button>
        </div>
      </form>
    @endif
  </section>
@endif
@push('scripts')
<script src="{{ asset('js/teacher-comments.js') }}" defer></script>
@endpush
@endsection
