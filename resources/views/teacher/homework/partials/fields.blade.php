@php
    $homework = $homework ?? null;
    $kindValue = old('kind', $homework?->kind->value ?? \App\Enums\HomeworkKind::Homework->value);
    $dateValue = old('date', $homework?->due_at->format('Y-m-d') ?? today()->toDateString());
    $periodValue = (string) old('period', $homework?->period?->number);
@endphp

<div class="row g-3">
  <div class="col-md-4">
    <label class="form-label fw-semibold" for="kind">Loại</label>
    <select class="form-select @error('kind') is-invalid @enderror" id="kind" name="kind" required>
      @foreach (\App\Enums\HomeworkKind::cases() as $kind)
        <option value="{{ $kind->value }}" @selected($kindValue === $kind->value)>{{ $kind->label() }}</option>
      @endforeach
    </select>
    @error('kind') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-4">
    <label class="form-label fw-semibold" for="date">Ngày</label>
    <input class="form-control @error('date') is-invalid @enderror" id="date" type="date" name="date" value="{{ $dateValue }}" @if (! $homework) min="{{ today()->toDateString() }}" @endif required>
    @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-md-4">
    <label class="form-label fw-semibold" for="period">Tiết (không bắt buộc)</label>
    <select class="form-select @error('period') is-invalid @enderror" id="period" name="period">
      <option value="">Không chọn tiết</option>
      @foreach ($periods as $period)
        <option value="{{ $period->number }}" @selected($periodValue === (string) $period->number)>Tiết {{ $period->number }} · {{ substr((string) $period->start_time, 0, 5) }}–{{ substr((string) $period->end_time, 0, 5) }}</option>
      @endforeach
    </select>
    @error('period') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12">
    <label class="form-label fw-semibold" for="content">Nội dung</label>
    <input class="form-control @error('content') is-invalid @enderror" id="content" type="text" name="content" maxlength="{{ \App\Services\Homework\HomeworkNoticeService::CONTENT_MAX }}" value="{{ old('content', $homework?->title) }}" placeholder="Ví dụ: Kiểm tra 15 phút chương 2" required>
    @error('content') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>

  <div class="col-12">
    <label class="form-label fw-semibold" for="note">Ghi chú (không bắt buộc)</label>
    <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="3" maxlength="{{ \App\Services\Homework\HomeworkNoticeService::NOTE_MAX }}">{{ old('note', $homework?->description) }}</textarea>
    @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
  </div>
</div>