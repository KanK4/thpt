@extends('layouts.admin')
@section('title', 'Nghỉ tiết, dạy thay, đổi phòng')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-changes.css') }}">
<script src="{{ asset('js/admin-changes.js') }}" defer></script>
@endpush

@section('content')
@php
  $days = [1 => 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'];
  $past = $date->lt(today());
  $byEntry = $changes->filter(fn ($c) => $c->change_date->isSameDay($date))->keyBy('timetable_entry_id');
  $type = old('type', 'cancelled');
  $className = $classes->firstWhere('id', $classId)?->name;
@endphp
<div class="chg">
  <section class="adm-card chg-main">
    <form method="GET" class="chg-filter">
      <label><span>Ngày</span><input class="form-control" type="date" name="ngay" value="{{ $date->toDateString() }}"></label>
      <label><span>Lớp</span>
        <select class="form-select" name="lop">
          <option value="">Chọn lớp</option>
          @foreach ($classes as $c) <option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option> @endforeach
        </select>
      </label>
      <button class="ds-btn ds-btn--outline">Xem tiết</button>
    </form>

    <form method="POST" action="{{ route('admin.changes.store') }}" class="chg-form">
      @csrf <input type="hidden" name="date" value="{{ $date->toDateString() }}">

      <fieldset>
        <legend>Tiết cần đổi <small>{{ $days[$date->dayOfWeekIso] }}, {{ $date->format('d/m/Y') }}</small></legend>
        @if ($entries->isEmpty())
          <p class="chg-empty">{{ $className ? "Lớp $className không có tiết nào trong ngày này. Hãy chọn ngày khác." : 'Chọn lớp để xem các tiết trong ngày.' }}</p>
        @else
          <div class="chg-periods">
            @foreach ($entries as $e)
              @php $done = $byEntry->get($e->id); @endphp
              <label class="chg-period">
                <input type="radio" name="entry" value="{{ $e->id }}" required @checked((int) old('entry') === $e->id)
                  data-label="tiết {{ $e->period->number }} ({{ $e->subject->name }})">
                <span class="chg-num">Tiết <b>{{ $e->period->number }}</b></span>
                <span class="chg-info">
                  <strong>{{ $e->subject->name }}</strong>
                  <span>{{ $e->teacher?->full_name ?? 'Chưa có giáo viên' }}</span>
                  @if ($done) <em class="chg-tag chg-tag--{{ $done->type->value }}">{{ $done->type->label() }}</em> @endif
                </span>
              </label>
            @endforeach
          </div>
        @endif
      </fieldset>

      <fieldset>
        <legend>Loại thay đổi</legend>
        <div class="chg-types">
          @foreach (['cancelled' => 'Nghỉ học', 'substitute' => 'Dạy thay', 'room_changed' => 'Đổi phòng'] as $value => $label)
            <label><input type="radio" name="type" value="{{ $value }}" @checked($type === $value)><span>{{ $label }}</span></label>
          @endforeach
        </div>
      </fieldset>

      <label class="chg-field" data-for="substitute"><span>Giáo viên dạy thay</span>
        <select class="form-select" name="teacher"><option value="">Chọn giáo viên</option>
          @foreach ($teachers as $t) <option value="{{ $t->id }}" @selected((int) old('teacher') === $t->id)>{{ $t->full_name }}</option> @endforeach
        </select>
      </label>
      <label class="chg-field" data-for="room_changed"><span>Phòng mới</span>
        <select class="form-select" name="room"><option value="">Chọn phòng</option>
          @foreach ($rooms as $r) <option value="{{ $r->id }}" @selected((int) old('room') === $r->id)>{{ $r->name }}</option> @endforeach
        </select>
      </label>
      <label class="chg-field"><span>Ghi chú (không bắt buộc)</span>
        <input class="form-control" name="note" maxlength="255" value="{{ old('note') }}" placeholder="Ví dụ: giáo viên đi tập huấn">
      </label>

      <div class="chg-save">
        <p class="chg-summary" aria-live="polite" data-class="{{ $className }}" data-date="{{ $date->format('d/m') }}">
          {{ $past ? 'Ngày này đã qua nên không thể đổi lịch.' : '' }}
        </p>
        <button class="ds-btn ds-btn--primary" @disabled($past || $entries->isEmpty())>Lưu thay đổi</button>
      </div>
    </form>
  </section>

  <section class="adm-card chg-side">
    <div class="adm-card-head"><h2>Thay đổi sắp tới <span class="chg-count">{{ $changes->count() }}</span></h2></div>
    @forelse ($changes->groupBy(fn ($c) => $c->change_date->toDateString()) as $items)
      @php $day = $items->first()->change_date; @endphp
      <h3 class="chg-day">{{ $days[$day->dayOfWeekIso] }}, {{ $day->format('d/m/Y') }}</h3>
      <ul class="chg-list">
        @foreach ($items as $c)
          <li class="chg-item chg-item--{{ $c->type->value }}">
            <div>
              <strong>{{ $c->entry->schoolClass->name }}, tiết {{ $c->entry->period->number }}: {{ $c->entry->subject->name }}</strong>
              <span class="chg-tag chg-tag--{{ $c->type->value }}">{{ $c->type->label() }}</span>
              <span>{{ $c->newTeacher?->full_name }}{{ $c->newRoom?->name }}</span>
              @if ($c->newTeacher && $c->newTeacher->user?->is_active === false)
                <span class="ds-badge ds-badge--bad">Đã bị khóa, cần chọn người khác</span>
              @endif
              @if ($c->note) <small>{{ $c->note }}</small> @endif
            </div>
            <form method="POST" action="{{ route('admin.changes.destroy', $c->id) }}" data-confirm="Hủy thay đổi này? Tiết học sẽ trở lại như thời khóa biểu." data-confirm-ok="Hủy thay đổi" data-confirm-danger="1">
              @csrf @method('DELETE') <button class="ds-btn ds-btn--soft ds-btn--sm">Hủy</button>
            </form>
          </li>
        @endforeach
      </ul>
    @empty
      <p class="chg-empty chg-empty--side">Chưa có thay đổi nào sắp tới.</p>
    @endforelse
  </section>
</div>
@endsection
