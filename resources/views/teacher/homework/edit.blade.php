@extends('layouts.teacher')

@section('title', 'Sửa báo lịch')

@section('content')
<div class="tch-hero-banner">
  <div>
    <h1 class="tch-hero-title">Sửa báo lịch</h1>
    <p class="tch-hero-desc">
      Lớp và môn giữ nguyên. Lưu thay đổi sẽ không gửi lại thông báo cho học sinh và phụ huynh.
    </p>
  </div>
</div>

<div class="tch-card">
  <form method="POST" action="{{ route('teacher.homework.update', $homework) }}">
    @csrf
    @method('PUT')

    <div class="mb-3">
      <label class="form-label fw-semibold" for="class_subject">Lớp · Môn</label>
      <input class="form-control" id="class_subject" type="text" value="{{ $homework->schoolClass->name }} · {{ $homework->subject->name }}" readonly>
    </div>

    @include('teacher.homework.partials.fields', ['homework' => $homework, 'periods' => $periods])

    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-primary" type="submit">Lưu thay đổi</button>
      <a class="btn btn-outline-secondary" href="{{ route('teacher.homework.index') }}">Hủy</a>
    </div>
  </form>
</div>
@endsection