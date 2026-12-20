@extends('layouts.teacher')

@section('title', 'Thu hồi công bố điểm')

@section('content')
@php
    $class = $assignment->schoolClass;
    $subject = $assignment->subject;
    $student = $score->student;
    $columnLabel = $score->type->label().($score->type === \App\Enums\ScoreType::Regular ? ' '.$score->seq : '');
    $value = rtrim(rtrim(number_format((float) $score->value, 2, ',', ''), '0'), ',');
    $backUrl = route('teacher.scores.show', ['assignment' => $assignment, 'semester' => $score->semester_id]);
    $reasonMin = \App\Services\Scores\ScorePublishService::REASON_MIN;
    $reasonMax = \App\Services\Scores\ScorePublishService::REASON_MAX;
@endphp

<a class="tch-back-link mb-3" href="{{ $backUrl }}">&larr; Về bảng điểm</a>

<section class="tch-card tch-narrow tch-unpub" aria-labelledby="h-unpub">
  <div class="tch-unpub-head">
    <span class="tch-unpub-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/></svg>
    </span>
    <div>
      <h1 id="h-unpub" class="h4 fw-bold mb-1">Thu hồi công bố điểm</h1>
      <p class="text-secondary mb-0">Đưa một ô điểm đã công bố về trạng thái nháp để sửa lại.</p>
    </div>
  </div>

  <div class="tch-unpub-summary">
    <dl class="tch-unpub-facts">
      <div><dt>Lớp · môn</dt><dd>{{ $class->name }} · {{ $subject->name }}</dd></div>
      <div><dt>Học kỳ</dt><dd>Học kỳ {{ $score->semester->number }}</dd></div>
      <div><dt>Học sinh</dt><dd>{{ $student->student_code }} · {{ $student->full_name }}</dd></div>
      <div><dt>Cột điểm</dt><dd>{{ $columnLabel }}</dd></div>
    </dl>
    <div class="tch-unpub-score">
      <span>Điểm đang công bố</span>
      <b>{{ $value }}</b>
    </div>
  </div>

  <div class="ds-alert ds-alert--warn tch-unpub-alert" role="note">
    <svg class="flex-shrink-0 mt-1" width="18" height="18" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>
    <p>
      Điểm sẽ quay về <strong>nháp</strong>: học sinh và phụ huynh không còn thấy điểm này cho đến khi bạn công bố lại.
      Việc thu hồi được ghi vào nhật ký kèm lý do.
    </p>
  </div>

  <form method="POST" action="{{ route('teacher.scores.unpublish', [$assignment, $score]) }}">
    @csrf
    <label for="reason" class="form-label fw-semibold">Lý do thu hồi</label>
    <textarea id="reason" name="reason" rows="4"
              class="form-control tch-unpub-reason @error('reason') is-invalid @enderror"
              minlength="{{ $reasonMin }}" maxlength="{{ $reasonMax }}" required
              aria-describedby="reason-help @error('reason') reason-error @enderror"
              placeholder="Ví dụ: Nhập nhầm điểm, cần sửa lại cho đúng.">{{ old('reason') }}</textarea>
    <div class="form-text" id="reason-help">Từ {{ $reasonMin }} đến {{ $reasonMax }} ký tự.</div>
    @error('reason')
      <div class="invalid-feedback d-block" id="reason-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="tch-unpub-actions">
      <button class="btn btn-primary" type="submit">Thu hồi công bố</button>
      <a class="btn btn-outline-secondary" href="{{ $backUrl }}">Hủy</a>
    </div>
  </form>
</section>
@endsection