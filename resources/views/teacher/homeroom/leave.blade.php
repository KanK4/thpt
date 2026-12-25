@extends('layouts.teacher')

@section('title', 'Đơn xin nghỉ lớp '.$class->name)

@section('content')
@include('teacher.homeroom._tabs', ['active' => 'leave'])

<h1 class="h3 fw-bold mb-3">Đơn xin nghỉ lớp {{ $class->name }}</h1>

<section class="tch-card mb-3" aria-labelledby="h-pending">
  <h2 id="h-pending" class="h5 fw-bold">Đang chờ duyệt ({{ $pending->count() }})</h2>
  @forelse ($pending as $leave)
    <article class="border-top py-3">
      <p class="fw-semibold mb-1">{{ $leave->student->full_name }} <span class="text-secondary fw-normal">· {{ $leave->student->student_code }}</span></p>
      <p class="mb-1">Nghỉ: {{ $leave->period() }}</p>
      <p class="mb-2 text-break" style="white-space:pre-line">{{ $leave->reason }}</p>
      <form method="POST" action="{{ route('teacher.homeroom.leave.decide', [$class, $leave]) }}" class="row g-2">
        @csrf
        <div class="col-12 col-md">
          <label class="visually-hidden" for="note-{{ $leave->id }}">Lời nhắn cho phụ huynh</label>
          <input class="form-control" id="note-{{ $leave->id }}" name="note" maxlength="255" placeholder="Lời nhắn cho phụ huynh (không bắt buộc)">
        </div>
        <div class="col-6 col-md-auto"><button class="btn btn-primary w-100" name="decision" value="approve" type="submit">Duyệt</button></div>
        <div class="col-6 col-md-auto"><button class="btn btn-outline-danger w-100" name="decision" value="reject" type="submit">Từ chối</button></div>
      </form>
    </article>
  @empty
    <p class="text-secondary mb-0">Không có đơn nào đang chờ.</p>
  @endforelse
</section>

@if ($done->isNotEmpty())
  <section class="tch-card" aria-labelledby="h-done">
    <h2 id="h-done" class="h5 fw-bold">Đã xử lý</h2>
    @foreach ($done as $leave)
      <div class="border-top py-2">
        <p class="mb-1"><strong>{{ $leave->student->full_name }}</strong> · {{ $leave->period() }} · {{ $leave->status->label() }}</p>
        <p class="small text-secondary mb-0 text-break">{{ $leave->reason }}@if ($leave->decision_note) — Lời nhắn: {{ $leave->decision_note }}@endif</p>
      </div>
    @endforeach
  </section>
@endif
@endsection
