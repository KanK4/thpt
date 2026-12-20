@extends('layouts.teacher')

@section('title', 'Sửa báo lịch')

@section('content')
<div class="tch-hero-banner tch-hero-compact">
  <div>
    <h1 class="tch-hero-title">Sửa báo lịch</h1>
    <p class="tch-hero-desc">
      Lớp và môn giữ nguyên. Lưu thay đổi sẽ không gửi lại thông báo cho học sinh và phụ huynh.
    </p>
  </div>
</div>

<div class="tch-card tch-hw-card">
  <form method="POST" action="{{ route('teacher.homework.update', $homework) }}" data-hw-form>
    @csrf
    @method('PUT')

    @include('teacher.homework.partials.fields', ['homework' => $homework, 'periods' => $periods, 'assignments' => null])

    <div class="tch-hw-actions">
      <button class="btn btn-primary" type="submit" data-hw-submit>Lưu thay đổi</button>
      <a class="btn btn-outline-secondary" href="{{ route('teacher.homework.index') }}">Hủy</a>
    </div>
  </form>
</div>

<script src="{{ asset('js/teacher-date-picker.js') }}" defer></script>
<script src="{{ asset('js/teacher-homework.js') }}" defer></script>
@endsection
