@extends('layouts.admin')
@section('title', 'Lên lớp')
@section('content')
<section class="adm-card">
  <form method="GET" class="adm-card-body row g-2">
    <label class="form-label" for="tu">Lớp hiện tại</label>
    <select class="form-select" id="tu" name="tu" onchange="this.form.submit()">
      <option value="">Chọn lớp</option>
      @foreach ($classes as $c) <option value="{{ $c->id }}" @selected($from?->id === $c->id)>{{ $c->name }} ({{ $c->academicYear->name }})</option> @endforeach
    </select>
  </form>
  @if ($from)
  <form method="POST" action="{{ route('admin.promotion.store') }}" class="adm-card-body">
    @csrf <input type="hidden" name="from" value="{{ $from->id }}">
    <label class="form-label" for="to">Chuyển đến</label>
    <select class="form-select mb-3" id="to" name="to" required>
      <option value="">Chọn lớp đích</option>
      @foreach ($targets as $c) <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->academicYear->name }})</option> @endforeach
      @if ($from->grade_level == 12) <option value="tot-nghiep">Tốt nghiệp</option> @endif
    </select>
    @forelse ($students as $s)
      <label class="d-block"><input type="checkbox" name="students[]" value="{{ $s->id }}" checked> {{ $s->student_code }} · {{ $s->full_name }}</label>
    @empty <p>Lớp không có học sinh đang học.</p>
    @endforelse
    <p class="mt-2">Bỏ dấu chọn ở em ở lại lớp. Hãy tạo năm học và lớp mới trước.</p>
    <button class="ds-btn ds-btn--primary">Xác nhận</button>
  </form>
  @endif
</section>
@endsection
