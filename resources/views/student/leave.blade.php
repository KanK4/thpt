@extends('layouts.student')

@section('title', 'Đơn xin nghỉ')

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/leave.css') }}">@endpush
@php
    $badge = ['pending' => 'ds-badge--warn', 'approved' => 'ds-badge--ok', 'rejected' => 'ds-badge--bad', 'cancelled' => ''];
    $counts = $leaves->countBy(fn ($l) => $l->status->value);
    $maxDays = (int) config('attendance.leave_max_days');
@endphp

<div @class(['lp-page', 'lp-page--send' => $canSend])>
<div class="lp-top">
<div class="head">
  <div>
    <h1>Đơn xin nghỉ</h1>
    <p class="muted">{{ $canSend ? 'Gửi cho giáo viên chủ nhiệm' : 'Đơn do phụ huynh gửi' }}</p>
  </div>
</div>

@include('student.partials.homeroom-contact')
</div>

@if (session('status'))
  <div class="ds-alert ds-alert--ok lp-alert" role="status"><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
  <div class="ds-alert ds-alert--bad lp-alert" role="alert">
    <div>@foreach ($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>
  </div>
@endif

<div @class(['lp', 'lp--send' => $canSend])>
  @if ($canSend)
    <section class="ds-card lp-slip" aria-labelledby="h-form">
      <h2 id="h-form">Viết đơn mới</h2>
      <form method="POST" action="{{ route('student.leave.store', $student) }}" data-lp-form data-max="{{ $maxDays }}">
        @csrf
        <div class="lp-quick" data-lp-quick hidden>
          <button type="button" data-start="0" data-len="1">Hôm nay</button>
          <button type="button" data-start="1" data-len="1">Ngày mai</button>
          <button type="button" data-start="0" data-len="2">2 ngày</button>
          <button type="button" data-start="0" data-len="3">3 ngày</button>
        </div>
        <div class="lp-dates">
          <div>
            <label class="ds-label" for="lv-from">Từ ngày</label>
            <input class="ds-input" id="lv-from" type="date" name="from_date" min="{{ $earliest }}" value="{{ old('from_date', today()->toDateString()) }}" required>
          </div>
          <div>
            <label class="ds-label" for="lv-to">Đến ngày</label>
            <input class="ds-input" id="lv-to" type="date" name="to_date" min="{{ $earliest }}" value="{{ old('to_date', today()->toDateString()) }}" required>
          </div>
        </div>
        <div class="lp-preview" aria-live="polite" data-lp-preview hidden>
          <p data-lp-total></p>
          <ol data-lp-days></ol>
        </div>
        <label class="ds-label" for="lv-reason">Lý do</label>
        <div class="lp-quick" data-lp-reasons hidden>
          <button type="button">Con bị ốm</button>
          <button type="button">Đưa con đi khám bệnh</button>
          <button type="button">Gia đình có việc</button>
        </div>
        <textarea class="ds-input" id="lv-reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
        <small class="lp-count" data-lp-count></small>
        <button class="ds-btn ds-btn--primary lp-send" type="submit">Gửi đơn</button>
      </form>
    </section>
  @endif

  <section class="ds-card lp-history" aria-labelledby="h-list">
    <h2 id="h-list">Đơn đã gửi</h2>
    @if ($leaves->isEmpty())
      <div class="lp-empty">
        <svg class="i" aria-hidden="true"><use href="#mail"/></svg>
        <p>Chưa có đơn nào.</p>
        <p class="muted">{{ $canSend ? 'Đơn bạn gửi sẽ hiện ở đây cùng kết quả duyệt.' : 'Khi phụ huynh gửi đơn, kết quả duyệt sẽ hiện ở đây.' }}</p>
      </div>
    @else
      <div class="lp-tabs" data-lp-tabs hidden>
        <button type="button" data-filter="" aria-pressed="true">Tất cả <b>{{ $leaves->count() }}</b></button>
        @foreach (\App\Enums\LeaveStatus::cases() as $status)
          @if ($counts->get($status->value))
            <button type="button" data-filter="{{ $status->value }}" aria-pressed="false">{{ $status->label() }} <b>{{ $counts[$status->value] }}</b></button>
          @endif
        @endforeach
      </div>
      <ul class="lp-list">
        @foreach ($leaves as $leave)
          @php $days = (int) $leave->from_date->diffInDays($leave->to_date) + 1; @endphp
          <li class="lp-item lp-{{ $leave->status->value }}" data-status="{{ $leave->status->value }}">
            <div class="lp-leaf" aria-hidden="true"><b>{{ $leave->from_date->format('d') }}</b><span>Th {{ $leave->from_date->format('n') }}</span></div>
            <div class="lp-body">
              <div class="lp-row"><b>{{ $leave->period() }}</b><span class="ds-badge {{ $badge[$leave->status->value] }}">{{ $leave->status->label() }}</span></div>
              <small class="muted">{{ $days }} ngày, gửi {{ $leave->created_at->format('d/m/Y H:i') }}</small>
              <p>{{ $leave->reason }}</p>
              @if ($leave->decision_note)<p class="lp-note">Giáo viên nhắn: {{ $leave->decision_note }}</p>@endif
              @if ($canSend && $leave->status === \App\Enums\LeaveStatus::Pending)
                <form method="POST" action="{{ route('student.leave.destroy', [$student, $leave]) }}">
                  @csrf
                  @method('DELETE')
                  <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit">Rút đơn</button>
                </form>
              @endif
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
</div>
</div>
@push('scripts')
  <script src="{{ asset('js/leave.js') }}" defer></script>
@endpush
@endsection
