@extends('layouts.student')

@section('title', 'Đơn xin nghỉ')

@section('content')
@include('student.partials.homeroom-contact')
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-pages.css') }}">@endpush
@php
    $badge = ['pending' => 'ds-badge--warn', 'approved' => 'ds-badge--ok', 'rejected' => 'ds-badge--bad', 'cancelled' => ''];
@endphp

<div class="head">
  <div>
    <h1>Đơn xin nghỉ</h1>
    <p class="muted">{{ $canSend ? 'Gửi cho giáo viên chủ nhiệm' : 'Đơn do phụ huynh gửi' }}</p>
  </div>
</div>

@if (session('status'))
  <div class="ds-alert ds-alert--ok lv-block" role="status"><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
  <div class="ds-alert ds-alert--bad lv-block" role="alert">
    <div>@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>
  </div>
@endif

@if ($canSend)
  <section class="ds-card lv-block" aria-labelledby="h-form">
    <h2 id="h-form">Viết đơn mới</h2>
    <form method="POST" action="{{ route('student.leave.store', $student) }}" class="lv-form">
      @csrf
      <div>
        <label class="ds-label" for="lv-from">Từ ngày</label>
        <input class="ds-input" id="lv-from" type="date" name="from_date" min="{{ $earliest }}" value="{{ old('from_date', today()->toDateString()) }}" required>
      </div>
      <div>
        <label class="ds-label" for="lv-to">Đến ngày</label>
        <input class="ds-input" id="lv-to" type="date" name="to_date" min="{{ $earliest }}" value="{{ old('to_date', today()->toDateString()) }}" required>
      </div>
      <div class="lv-wide">
        <label class="ds-label" for="lv-reason">Lý do</label>
        <textarea class="ds-input" id="lv-reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
      </div>
      <div class="lv-wide"><button class="ds-btn ds-btn--primary" type="submit">Gửi đơn</button></div>
    </form>
  </section>
@endif

<section class="ds-card lv-block" aria-labelledby="h-list">
  <h2 id="h-list">Đơn đã gửi</h2>
  @if ($leaves->isEmpty())
    <p class="muted">Chưa có đơn nào.</p>
  @else
    <ul class="lv-list">
      @foreach ($leaves as $leave)
        <li>
          <div class="lv-row"><b>{{ $leave->period() }}</b><span class="ds-badge {{ $badge[$leave->status->value] }}">{{ $leave->status->label() }}</span></div>
          <p class="lv-text">{{ $leave->reason }}</p>
          @if ($leave->decision_note)<p class="muted lv-text">Giáo viên nhắn: {{ $leave->decision_note }}</p>@endif
          @if ($canSend && $leave->status === \App\Enums\LeaveStatus::Pending)
            <form method="POST" action="{{ route('student.leave.destroy', [$student, $leave]) }}">
              @csrf
              @method('DELETE')
              <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit">Rút đơn</button>
            </form>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>
@push('scripts')
  <script src="{{ asset('js/student-pages.js') }}" defer></script>
@endpush
@endsection
