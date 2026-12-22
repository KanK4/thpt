@extends('layouts.admin')
@section('title', 'Nghỉ tiết, dạy thay, đổi phòng')
@section('content')
<section class="adm-card mb-3">
  <form method="GET" class="adm-card-body row g-2">
    <div class="col-md-6"><input class="form-control" type="date" name="ngay" value="{{ $date->toDateString() }}" aria-label="Ngày"></div>
    <div class="col-md-6"><select class="form-select" name="lop" aria-label="Lớp">
      @foreach ($classes as $c) <option value="{{ $c->id }}" @selected($classId === $c->id)>{{ $c->name }}</option> @endforeach
    </select></div>
    <div><button class="ds-btn ds-btn--outline">Xem tiết</button></div>
  </form>
  <form method="POST" action="{{ route('admin.changes.store') }}" class="adm-card-body row g-2">
    @csrf <input type="hidden" name="date" value="{{ $date->toDateString() }}">
    <select class="form-select" name="entry" required aria-label="Tiết">
      @forelse ($entries as $e) <option value="{{ $e->id }}">Tiết {{ $e->period->number }}: {{ $e->subject->name }} ({{ $e->teacher?->full_name }})</option>
      @empty <option value="">Chọn lớp và ngày có tiết, rồi bấm Xem tiết</option> @endforelse
    </select>
    <select class="form-select" name="type" aria-label="Loại thay đổi">
      <option value="cancelled">Nghỉ học</option><option value="substitute">Dạy thay</option><option value="room_changed">Đổi phòng</option>
    </select>
    <select class="form-select" name="teacher" aria-label="Giáo viên dạy thay"><option value="">Giáo viên dạy thay (nếu có)</option>
      @foreach ($teachers as $t) <option value="{{ $t->id }}">{{ $t->full_name }}</option> @endforeach
    </select>
    <select class="form-select" name="room" aria-label="Phòng mới"><option value="">Phòng mới (nếu có)</option>
      @foreach ($rooms as $r) <option value="{{ $r->id }}">{{ $r->name }}</option> @endforeach
    </select>
    <input class="form-control" name="note" maxlength="255" placeholder="Ghi chú">
    <div><button class="ds-btn ds-btn--primary">Lưu thay đổi</button></div>
  </form>
</section>
<section class="adm-card">
  <table class="adm-table adm-table--cards">
    <thead><tr><th>Ngày</th><th>Lớp, tiết</th><th>Thay đổi</th><th></th></tr></thead>
    <tbody>
    @forelse ($changes as $c)
      <tr>
        <td data-label="Ngày">{{ $c->change_date->format('d/m/Y') }}</td>
        <td data-label="Lớp, tiết">{{ $c->entry->schoolClass->name }}, tiết {{ $c->entry->period->number }} ({{ $c->entry->subject->name }})</td>
        <td data-label="Thay đổi">{{ $c->type->label() }} {{ $c->newTeacher?->full_name }} {{ $c->newRoom?->name }}</td>
        <td><form method="POST" action="{{ route('admin.changes.destroy', $c->id) }}">@csrf @method('DELETE') <button class="ds-btn ds-btn--soft ds-btn--sm">Hủy</button></form></td>
      </tr>
    @empty <tr><td colspan="4">Chưa có thay đổi nào sắp tới.</td></tr>
    @endforelse
    </tbody>
  </table>
</section>
@endsection
