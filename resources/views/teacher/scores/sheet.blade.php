@extends('layouts.teacher')

@section('title', 'Bảng điểm '.$sheet->assignment->schoolClass->name.' · '.$sheet->assignment->subject->name)

@section('content')
@php
    $assignment = $sheet->assignment;
    $class = $assignment->schoolClass;
    $subject = $assignment->subject;
    $editable = $sheet->isEditable();
    $draftCount = $editable ? $sheet->draftCount() : 0;

    // Điểm hiển thị dấu phẩy, giữ 1 chữ số thập phân (vd: "8,0"), giữ nguyên 2 chữ số nếu khác 0 (vd: "7,25").
    $fmt = static function (?string $value): string {
        if ($value === null) {
            return '';
        }
        $two = number_format((float) $value, 2, ',', '');

        return str_ends_with($two, '0') ? number_format((float) $value, 1, ',', '') : $two;
    };

    $columns = [];
    if ($sheet->scorable) {
        for ($i = 1; $i <= $sheet->regularColumns; $i++) {
            $columns[] = ['type' => \App\Enums\ScoreType::Regular, 'seq' => $i, 'label' => 'TX'.$i];
        }
        $columns[] = ['type' => \App\Enums\ScoreType::Midterm, 'seq' => 1, 'label' => 'GK'];
        $columns[] = ['type' => \App\Enums\ScoreType::Final, 'seq' => 1, 'label' => 'CK'];
    }

    // Số ô trống mỗi cột, tính trên cả lớp (không đổi theo ô tìm kiếm).
    $emptyCounts = [];
    foreach ($columns as $col) {
        $emptyCounts[$col['label']] = $sheet->students
            ->filter(fn ($student) => $sheet->score($student->id, $col['type'], $col['seq']) === null)
            ->count();
    }

    // Tìm theo tên hoặc mã, không phân biệt hoa thường và dấu. Lọc ở máy chủ nên không cần JavaScript.
    $query = request()->query('q');
    $query = is_string($query) ? trim($query) : '';
    $normalize = static fn (string $text): string => mb_strtolower(\Illuminate\Support\Str::ascii($text));
    $rows = $query === ''
        ? $sheet->students
        : $sheet->students->filter(
            fn ($student) => str_contains($normalize($student->student_code.' '.$student->full_name), $normalize($query))
        );

    // Học sinh đầu tiên còn trống ở mỗi cột (trong danh sách đang hiện), để nhảy tới.
    $firstEmpty = [];
    foreach ($columns as $col) {
        $firstEmpty[$col['label']] = $rows->first(
            fn ($student) => $sheet->score($student->id, $col['type'], $col['seq']) === null
        )?->id;
    }
@endphp

<div class="tch-sheet-header-card tch-sheet-compact">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <a class="tch-back-btn" href="{{ route('teacher.scores.index') }}" title="Danh sách lớp và môn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        <span class="visually-hidden">Danh sách lớp và môn</span>
      </a>
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div class="min-w-0">
        <h1 class="h3 fw-bold mb-1">Lớp {{ $class->name }} · {{ $subject->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Học kỳ <strong>{{ $sheet->semester->number }}</strong></span>
          <span class="tch-meta-pill">Sĩ số <strong>{{ $sheet->students->count() }}</strong> học sinh</span>
        </div>
      </div>
    </div>

    <div class="tch-sheet-actions">
      <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
        <ul class="nav nav-pills gap-1 mb-0">
          @foreach ($semesters as $item)
            <li class="nav-item">
              <a class="nav-link @if ($item->id === $sheet->semester->id) active @endif"
                 href="{{ route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $item->id]) }}"
                 @if ($item->id === $sheet->semester->id) aria-current="page" @endif>
                Học kỳ {{ $item->number }}@if ($item->isLocked()) (đã khóa)@endif
              </a>
            </li>
          @endforeach
        </ul>
      </nav>
      <span class="tch-sheet-links">
        <a class="tch-back-link" href="{{ route('teacher.subject.stats', ['assignment' => $assignment, 'semester' => $sheet->semester->id]) }}">Thống kê</a>
        <a class="tch-back-link" href="{{ route('teacher.subject.history', ['assignment' => $assignment, 'semester' => $sheet->semester->id]) }}">Lịch sử sửa điểm</a>
      </span>
    </div>
  </div>
</div>

@if (! $sheet->scorable)
  <div class="alert alert-info tch-alert" role="status">
    Môn này không nhập điểm số (môn nhận xét hoặc không có ở khối {{ $class->grade_level }}).
  </div>
@elseif ($sheet->semester->isLocked())
  <div class="alert alert-warning tch-alert" role="status">
    Học kỳ này đã khóa điểm, bạn chỉ xem được, không sửa được.
  </div>
@else
  <div class="tch-hint" role="note">
    <details class="tch-howto">
      <summary>Cách nhập điểm</summary>
      <p class="mb-1">
        Nhập điểm từ <strong>0 đến 10</strong>, tối đa 1 chữ số thập phân (ví dụ <strong>8,5</strong>), rồi bấm <strong>"Lưu"</strong> hoặc phím <span class="tch-kbd">Enter</span>. Dùng phím <span class="tch-kbd">Tab</span> để chuyển nhanh.
      </p>
      <p class="mb-0">
        Ô có biểu tượng
        <svg class="score-lock" width="12" height="12" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 1a3 3 0 0 0-3 3v2H4a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1V4a3 3 0 0 0-3-3zm-1.5 3a1.5 1.5 0 0 1 3 0v2h-3V4z"/></svg>
        <strong>khóa</strong> là điểm đã công bố, chỉ xem. Chỉ sửa và xóa được điểm nháp; muốn sửa điểm đã công bố, bấm <strong>Thu hồi</strong> (cần nêu lý do), sửa rồi công bố lại.
      </p>
    </details>

    <div class="tch-legend" aria-label="Chú giải trạng thái ô điểm">
      <span class="tch-legend-item">
        <span class="tch-legend-swatch tch-legend-empty" aria-hidden="true">—</span>
        <span>Chưa nhập</span>
      </span>
      <span class="tch-legend-item">
        <span class="tch-legend-swatch tch-legend-draft" aria-hidden="true">8,5</span>
        <span>Điểm nháp</span>
      </span>
      <span class="tch-legend-item">
        <span class="tch-legend-swatch tch-legend-locked" aria-hidden="true">
          <svg width="11" height="11" viewBox="0 0 16 16" focusable="false"><path fill="currentColor" d="M8 1a3 3 0 0 0-3 3v2H4a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1V4a3 3 0 0 0-3-3zm-1.5 3a1.5 1.5 0 0 1 3 0v2h-3V4z"/></svg>
        </span>
        <span>Đã công bố</span>
      </span>
    </div>
  </div>

@endif

@if ($sheet->students->isEmpty())
  <div class="tch-card text-center py-5"><p class="mb-0 text-secondary">Lớp này chưa có học sinh trong học kỳ này.</p></div>
@elseif (! $sheet->scorable)
  {{-- Không có cột điểm để hiển thị --}}
@else
  <div class="tch-sheet-tools">
  <form class="tch-search" method="GET" action="{{ route('teacher.scores.show', $assignment) }}" role="search">
      <input type="hidden" name="semester" value="{{ $sheet->semester->id }}">
      <label class="visually-hidden" for="q">Tìm học sinh theo tên hoặc mã</label>
      <input class="form-control" id="q" type="search" name="q" value="{{ $query }}" maxlength="100" placeholder="Tìm theo tên hoặc mã học sinh">
      <button class="btn btn-outline-primary" type="submit">Tìm</button>
      @if ($query !== '')
        <a class="btn btn-outline-secondary" href="{{ route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $sheet->semester->id]) }}">Bỏ lọc</a>
        <span class="tch-search-result" role="status">Tìm thấy {{ $rows->count() }} trên {{ $sheet->students->count() }} học sinh.</span>
      @endif
    </form>

    @if ($editable)
      @if ($draftCount > 0)
        <form class="tch-draftbar" method="POST" action="{{ route('teacher.scores.publish', $assignment) }}" data-draft-form>
          @csrf
          <input type="hidden" name="semester_id" value="{{ $sheet->semester->id }}">
          <p class="tch-draftbar-text mb-0">Có <strong data-draft-count>{{ $draftCount }}</strong> điểm nháp. Học sinh và phụ huynh chỉ thấy điểm sau khi bạn công bố.</p>
          <button class="btn btn-primary" type="submit" data-draft-button>Công bố {{ $draftCount }} điểm nháp</button>
        </form>
      @else
        <div class="tch-draftbar d-none" data-draft-reload role="note">
          Vừa có điểm nháp mới. <a href="{{ request()->fullUrl() }}">Tải lại trang</a> để hiện nút công bố.
        </div>
      @endif
    @endif
  </div>

  @if ($editable)
    <p class="tch-save-status" data-score-status role="status" aria-live="polite"></p>
  @endif

  <div class="tch-card tch-card-flush">
    <div class="table-responsive tch-sheet-scroll" role="region" aria-label="Bảng điểm, cuộn để xem thêm" tabindex="0">
      <table class="table table-hover score-table mb-0" @if ($editable) data-score-table @endif
             aria-label="Bảng điểm lớp {{ $class->name }} môn {{ $subject->name }} học kỳ {{ $sheet->semester->number }}">
        <thead>
          <tr>
            <th scope="col" class="text-start">Học sinh</th>
            @foreach ($columns as $col)
              <th scope="col" data-col="{{ $col['label'] }}" title="Điểm {{ $col['type']->label() }}">
                <div class="score-col-header">
                  <span class="score-col-badge">{{ $col['label'] }}</span>
                  @php
                      $missing = $emptyCounts[$col['label']];
                      $firstId = $firstEmpty[$col['label']] ?? null;
                  @endphp
                  @if ($editable && $missing > 0 && $firstId)
                    <a class="score-jump" href="#o-{{ $col['label'] }}-{{ $firstId }}" data-jump-empty>
                      <span class="score-empty-count is-missing">{{ $missing }} ô trống</span>
                      <span class="visually-hidden">, nhảy tới ô trống đầu tiên</span>
                    </a>
                  @else
                    <span class="score-empty-count">{{ $missing > 0 ? $missing.' ô trống' : 'Đã đủ' }}</span>
                  @endif
                </div>
              </th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $student)
            <tr>
              <th scope="row">
                <div class="score-student-wrap">
                  <span class="score-code">{{ $student->student_code }}</span>
                  <span class="score-name">{{ $student->full_name }}</span>
                </div>
              </th>

              @foreach ($columns as $col)
                @php
                    $score = $sheet->score($student->id, $col['type'], $col['seq']);
                    $isDraft = $score === null || $score->status === \App\Enums\ScoreStatus::Draft;
                    $cellName = 'điểm '.$col['type']->label().($col['type'] === \App\Enums\ScoreType::Regular ? ' '.$col['seq'] : '').' của '.$student->full_name;
                @endphp
                <td @if ($score === null && ($firstEmpty[$col['label']] ?? null) === $student->id) id="o-{{ $col['label'] }}-{{ $student->id }}" @endif>
                  @if ($editable && $isDraft)
                    <div class="score-cell">
                      <div class="score-capsule">
                        <form class="score-form" method="POST" action="{{ route('teacher.scores.store', $assignment) }}">
                          @csrf
                          <input type="hidden" name="student_id" value="{{ $student->id }}">
                          <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                          <input type="hidden" name="semester_id" value="{{ $sheet->semester->id }}">
                          <input type="hidden" name="type" value="{{ $col['type']->value }}">
                          <input type="hidden" name="seq" value="{{ $col['seq'] }}">
                          <input class="form-control form-control-sm score-input" type="text" inputmode="decimal"
                                 autocomplete="off" name="value" value="{{ $fmt($score?->value) }}"
                                 placeholder="—" aria-label="Nhập {{ $cellName }}">
                          <button class="btn btn-sm btn-outline-primary score-save-btn" type="submit" aria-label="Lưu {{ $cellName }}">Lưu</button>
                        </form>

                        @if ($score)
                          <form class="score-form" method="POST" action="{{ route('teacher.scores.destroy', [$assignment, $score]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm score-delete" type="submit" aria-label="Xóa {{ $cellName }}">Xóa</button>
                          </form>
                        @endif
                      </div>
                    </div>
                  @elseif ($score)
                    <div class="score-cell">
                      <span class="score-locked">
                        {{ $fmt($score->value) }}
                        @if ($score->status === \App\Enums\ScoreStatus::Published)
                          <svg class="score-lock" width="12" height="12" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 1a3 3 0 0 0-3 3v2H4a1 1 0 0 0-1 1v7a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h-1V4a3 3 0 0 0-3-3zm-1.5 3a1.5 1.5 0 0 1 3 0v2h-3V4z"/></svg>
                        @endif
                        <span class="visually-hidden">({{ $score->status->label() }})</span>
                      </span>
                      @if ($editable && $score->status === \App\Enums\ScoreStatus::Published)
                        <a class="score-unpublish" href="{{ route('teacher.scores.unpublish.form', [$assignment, $score]) }}" aria-label="Thu hồi công bố {{ $cellName }}">Thu hồi</a>
                      @endif
                    </div>
                  @else
                    <div class="score-cell"><span class="score-empty-readonly" aria-label="Chưa có điểm">–</span></div>
                  @endif
                </td>
              @endforeach
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

@push('scripts')
  @if ($editable)
    <script src="{{ asset('js/score-sheet.js') }}"></script>
  @endif
  <script>
    (function () {
      try {
        var header = document.querySelector('.tch-header');
        var setNav = function () {
          if (header) { document.documentElement.style.setProperty('--tch-nav-h', header.offsetHeight + 'px'); }
        };
        setNav();
        window.addEventListener('resize', setNav);
        document.addEventListener('click', function (e) {
          var link = e.target.closest ? e.target.closest('[data-jump-empty]') : null;
          if (!link) { return; }
          setTimeout(function () {
            var cell = document.getElementById(decodeURIComponent(location.hash.slice(1)));
            var input = cell ? cell.querySelector('input[name="value"]') : null;
            if (input) { input.focus({ preventScroll: true }); }
          }, 0);
        });
      } catch (e) {}
    })();
  </script>
@endpush
@endsection
