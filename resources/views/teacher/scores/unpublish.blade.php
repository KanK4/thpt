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

<div class="tch-card tch-narrow">
  <h1 class="h4 fw-bold mb-3">Thu hồi công bố điểm</h1>

  <dl class="row mb-3">
    <dt class="col-sm-3">Lớp, môn</dt>
    <dd class="col-sm-9">{{ $class->name }} · {{ $subject->name }}</dd>
    <dt class="col-sm-3">Học kỳ</dt>
    <dd class="col-sm-9">{{ $score->semester->number }}</dd>
    <dt class="col-sm-3">Học sinh</dt>
    <dd class="col-sm-9">{{ $student->student_code }} · {{ $student->full_name }}</dd>
    <dt class="col-sm-3">Cột điểm</dt>
    <dd class="col-sm-9">{{ $columnLabel }}</dd>
    <dt class="col-sm-3">Điểm</dt>
    <dd class="col-sm-9"><span class="score-locked">{{ $value }}</span></dd>
  </dl>

  <p class="alert alert-warning tch-alert">
    Điểm sẽ quay về <strong>nháp</strong>: học sinh và phụ huynh không còn thấy điểm này cho đến khi bạn công bố lại.
    Việc thu hồi được ghi vào nhật ký kèm lý do.
  </p>

  <form method="POST" action="{{ route('teacher.scores.unpublish', [$assignment, $score]) }}">
    @csrf
    <div class="mb-3">
      <label for="reason" class="form-label fw-semibold">Lý do thu hồi</label>
      <textarea id="reason" name="reason" rows="3"
                class="form-control @error('reason') is-invalid @enderror"
                minlength="{{ $reasonMin }}" maxlength="{{ $reasonMax }}" required>{{ old('reason') }}</textarea>
      <div class="form-text">Từ {{ $reasonMin }} đến {{ $reasonMax }} ký tự.</div>
    </div>

    <div class="d-flex gap-2">
      <button class="btn btn-primary" type="submit">Thu hồi công bố</button>
      <a class="btn btn-outline-secondary" href="{{ $backUrl }}">Hủy</a>
    </div>
  </form>
</div>
@endsection
