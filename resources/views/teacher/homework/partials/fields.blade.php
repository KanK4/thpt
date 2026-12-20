@php
    $homework = $homework ?? null;
    $assignments = $assignments ?? null;
    $kindValue = old('kind', $homework?->kind->value ?? \App\Enums\HomeworkKind::Homework->value);
    $dateValue = old('date', $homework?->due_at->format('Y-m-d') ?? today()->toDateString());
    $periodValue = (string) old('period', $homework?->period?->number);
    $contentMax = \App\Services\Homework\HomeworkNoticeService::CONTENT_MAX;
    $noteMax = \App\Services\Homework\HomeworkNoticeService::NOTE_MAX;
    $contentValue = old('content', $homework?->title);
    $noteValue = old('note', $homework?->description);
@endphp

<div class="tch-hw-grid">
  {{-- Ô 1: Lớp · Môn (trang tạo mới: chọn; trang sửa: chỉ đọc) --}}
  <div class="tch-hw-f tch-hw-f--class">
    @if ($assignments !== null)
      <label class="form-label fw-semibold" for="assignment_id">Lớp · Môn</label>
      <select class="form-select @error('assignment_id') is-invalid @enderror" id="assignment_id" name="assignment_id" required>
        <option value="" disabled @selected(! old('assignment_id'))>Chọn lớp và môn</option>
        @foreach ($assignments as $assignment)
          <option value="{{ $assignment->id }}" @selected((string) old('assignment_id') === (string) $assignment->id)>{{ $assignment->schoolClass->name }} · {{ $assignment->subject->name }}</option>
        @endforeach
      </select>
      @error('assignment_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    @elseif ($homework)
      <label class="form-label fw-semibold" for="class_subject">Lớp · Môn</label>
      <input class="form-control" id="class_subject" type="text" value="{{ $homework->schoolClass->name }} · {{ $homework->subject->name }}" readonly>
    @endif
  </div>

  <div class="tch-hw-f tch-hw-f--kind">
    <label class="form-label fw-semibold" for="kind">Loại</label>
    <select class="form-select @error('kind') is-invalid @enderror" id="kind" name="kind" required>
      @foreach (\App\Enums\HomeworkKind::cases() as $kind)
        <option value="{{ $kind->value }}" @selected($kindValue === $kind->value)>{{ $kind->label() }}</option>
      @endforeach
    </select>
    @error('kind') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="tch-hw-f tch-hw-f--date" data-tch-pick="field">
    <label class="form-label fw-semibold" for="date">Ngày</label>
    <input class="form-control @error('date') is-invalid @enderror" id="date" type="date" name="date" value="{{ $dateValue }}" @if (! $homework) min="{{ today()->toDateString() }}" @endif required>
    @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="tch-hw-f tch-hw-f--period">
    <label class="form-label fw-semibold" for="period">Tiết <span class="tch-hw-opt">(không bắt buộc)</span></label>
    <select class="form-select @error('period') is-invalid @enderror" id="period" name="period">
      <option value="">Không chọn tiết</option>
      @foreach ($periods as $period)
        <option value="{{ $period->number }}" @selected($periodValue === (string) $period->number)>Tiết {{ $period->number }} · {{ substr((string) $period->start_time, 0, 5) }}–{{ substr((string) $period->end_time, 0, 5) }}</option>
      @endforeach
    </select>
    @error('period') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="tch-hw-f tch-hw-f--wide">
    <div class="tch-hw-labelrow">
      <label class="form-label fw-semibold mb-0" for="content">Nội dung</label>
      <span class="tch-hw-count" data-hw-count-for="content" data-max="{{ $contentMax }}" hidden aria-hidden="true"></span>
    </div>
    <input class="form-control @error('content') is-invalid @enderror" id="content" type="text" name="content" maxlength="{{ $contentMax }}" value="{{ $contentValue }}" placeholder="Ví dụ: Kiểm tra 15 phút chương 2" required>
    @error('content') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="tch-hw-f tch-hw-f--wide">
    <div class="tch-hw-labelrow">
      <label class="form-label fw-semibold mb-0" for="note">Ghi chú <span class="tch-hw-opt">(không bắt buộc)</span></label>
      <span class="tch-hw-count" data-hw-count-for="note" data-max="{{ $noteMax }}" hidden aria-hidden="true"></span>
    </div>
    <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="2" maxlength="{{ $noteMax }}">{{ $noteValue }}</textarea>
    @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
</div>
