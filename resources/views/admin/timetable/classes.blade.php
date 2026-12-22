@extends('layouts.admin')

@section('title', 'Thời khóa biểu lớp')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-timetable.css') }}">
<script src="{{ asset('js/admin-timetable.js') }}" defer></script>
@endpush

@section('content')
@php
    $q = fn (array $extra = []) => array_filter(['hk' => $semester?->id, 'lop' => $class?->id] + $extra);
@endphp

<div class="tkb">
<div class="tkb-head">
  <div>
    <h1>Thời khóa biểu lớp {{ $class?->name }}</h1>
    <p>Bấm vào một ô để xếp hoặc đổi tiết. Hệ thống tự chặn trùng giáo viên, trùng phòng.</p>
  </div>
  <div class="tkb-actions">
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.import.template.xlsx') }}">Tải mẫu Excel</a>
    <a class="ds-btn ds-btn--primary" href="{{ route('admin.timetable.classes.import') }}">Nhập từ Excel/CSV</a>
    @if ($semester)
      <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.export', ['hk' => $semester->id]) }}">Xuất CSV</a>
    @endif
  </div>
</div>

@if ($semesters->isEmpty())
  <div class="adm-card"><p class="adm-empty">Trường chưa có học kỳ nào của năm học hiện tại.</p></div>
@else
  <form method="GET" action="{{ route('admin.timetable.classes.index') }}" class="adm-card adm-reveal mb-3" id="adm-tt-filter">
    <div class="adm-card-body adm-tt-filter">
      <div>
        <label class="ds-label" for="hk">Học kỳ</label>
        <select class="form-select" id="hk" name="hk" data-autosubmit>
          @foreach ($semesters as $s)
            <option value="{{ $s->id }}" @selected($semester?->id === $s->id)>Học kỳ {{ $s->number }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="ds-label" for="lop">Lớp</label>
        <select class="form-select" id="lop" name="lop" data-autosubmit>
          @foreach ($classes as $c)
            <option value="{{ $c->id }}" @selected($class?->id === $c->id)>{{ $c->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="adm-tt-count"><b>{{ $total }}</b><span>tiết / tuần</span></div>
      <noscript><button class="ds-btn ds-btn--primary" type="submit">Xem</button></noscript>
    </div>
  </form>

  @if ($classes->isEmpty())
    <div class="adm-card"><p class="adm-empty">Năm học này chưa có lớp nào.</p></div>
  @elseif ($class && $semester)
    @if ($slot)
      @php
          $entry = $slot['entry'];
          $period = $slot['period'];
          $pickedAssignment = old('assignment_id', $entry ? $assignments->first(fn ($a) => $a->subject_id === $entry->subject_id && $a->teacher_id === $entry->teacher_id)?->id : null);
          $pickedRoom = old('room_id', $entry?->room_id);
      @endphp
      <section class="adm-card tkb-drawer" id="sua" aria-labelledby="edit-h">
        <div class="adm-card-head">
          <h2 id="edit-h">{{ $entry ? 'Sửa' : 'Xếp' }} tiết {{ $period->number }} · {{ $dayNames[$slot['day']] }} · lớp {{ $class->name }}</h2>
          <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('admin.timetable.classes.index', $q()) }}">Đóng</a>
        </div>
        <div class="adm-card-body">
          @error('slot')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
          @if ($assignments->isEmpty())
            <p class="adm-muted mb-0">Lớp này chưa có phân công giảng dạy nên chưa chọn được môn. Hãy phân công giáo viên dạy môn cho lớp trước.</p>
          @else
            <form method="POST" action="{{ route('admin.timetable.classes.save') }}" class="adm-tt-form">
              @csrf
              <input type="hidden" name="hk" value="{{ $semester->id }}">
              <input type="hidden" name="lop" value="{{ $class->id }}">
              <input type="hidden" name="tiet" value="{{ $period->id }}">
              <input type="hidden" name="thu" value="{{ $slot['day'] }}">
              <div>
                <label class="ds-label" for="assignment_id">Môn · giáo viên</label>
                <select class="form-select" id="assignment_id" name="assignment_id" required>
                  <option value="">— Chọn —</option>
                  @foreach ($assignments as $a)
                    <option value="{{ $a->id }}" @selected((string) $pickedAssignment === (string) $a->id)>{{ $a->subject?->name }} · {{ $a->teacher?->full_name }}</option>
                  @endforeach
                </select>
              </div>
              <div>
                <label class="ds-label" for="room_id">Phòng (không bắt buộc)</label>
                <select class="form-select" id="room_id" name="room_id">
                  <option value="">— Chưa xếp phòng —</option>
                  @foreach ($rooms as $r)
                    <option value="{{ $r->id }}" @selected((string) $pickedRoom === (string) $r->id)>{{ $r->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="adm-tt-form-actions">
                <button class="ds-btn ds-btn--primary" type="submit">{{ $entry ? 'Lưu thay đổi' : 'Thêm tiết' }}</button>
              </div>
            </form>
            @if ($entry)
              <form method="POST" action="{{ route('admin.timetable.classes.clear') }}" class="mt-2" data-confirm="Bỏ tiết {{ $entry->subject?->name }} này khỏi thời khóa biểu?" data-confirm-title="Bỏ tiết" data-confirm-ok="Bỏ tiết">
                @csrf @method('DELETE')
                <input type="hidden" name="hk" value="{{ $semester->id }}">
                <input type="hidden" name="lop" value="{{ $class->id }}">
                <input type="hidden" name="tiet" value="{{ $period->id }}">
                <input type="hidden" name="thu" value="{{ $slot['day'] }}">
                <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit">Xóa tiết này</button>
              </form>
            @endif
          @endif
        </div>
      </section>
    @endif

    @php
        $today = now()->dayOfWeekIso;
        $current = null;
    @endphp
    <div class="tkb-subjects" aria-label="Lọc theo môn">
      @foreach ($entries->groupBy('subject_id') as $id => $group)
        <button type="button" class="tkb-chip" data-subject="{{ $id }}" aria-pressed="false" style="--h: {{ ($id * 47) % 360 }}">{{ $group->first()->subject?->name }} <b>{{ $group->count() }}</b></button>
      @endforeach
    </div>

    <div class="tkb-days" role="group" aria-label="Chọn ngày">
      @foreach ($days as $d)
        <button type="button" data-day="{{ $d }}" @if($d === $today) data-today @endif>{{ $dayNames[$d] }}</button>
      @endforeach
    </div>

    <section class="adm-card tkb-board mb-3" aria-label="Thời khóa biểu lớp {{ $class->name }}">
      <div class="tkb-scroll">
        <table class="adm-tt">
          <caption class="visually-hidden">Thời khóa biểu lớp {{ $class->name }}, học kỳ {{ $semester->number }}</caption>
          <thead>
            <tr>
              <th scope="col" class="adm-tt-corner">Tiết</th>
              @foreach ($days as $d)<th scope="col" data-col="{{ $d }}" @class(['is-today' => $d === $today])>{{ $dayNames[$d] }}</th>@endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($periods as $p)
              @php $session = substr((string) $p->start_time, 0, 5) < '12:00' ? 'Buổi sáng' : 'Buổi chiều'; @endphp
              @if ($session !== $current)
                @php $current = $session; @endphp
                <tr class="tkb-session"><th colspan="{{ count($days) + 1 }}" scope="colgroup"><span>{{ $session }}</span></th></tr>
              @endif
              <tr @class(['tkb-free' => collect($days)->every(fn ($d) => ! $entries->get($d.'-'.$p->id))])>
                <th scope="row" class="adm-tt-period"><b>{{ $p->number }}</b><small>{{ substr((string) $p->start_time, 0, 5) }}</small></th>
                @foreach ($days as $d)
                  @php
                      $e = $entries->get($d.'-'.$p->id);
                      $href = route('admin.timetable.classes.index', $q(['thu' => $d, 'tiet' => $p->id])).'#sua';
                      $active = $slot && $slot['day'] === $d && $slot['period']->id === $p->id;
                  @endphp
                  <td data-col="{{ $d }}" @class(['is-today' => $d === $today])>
                    @if ($e)
                      <a class="adm-tt-cell {{ $active ? 'is-active' : '' }}" href="{{ $href }}" data-subject="{{ $e->subject_id }}" style="--h: {{ ($e->subject_id * 47) % 360 }}" title="Sửa tiết này">
                        <b>{{ $e->subject?->name }}</b>
                        <small>{{ $e->teacher?->full_name }}</small>
                        @if ($e->room)<em>{{ $e->room->name }}</em>@endif
                      </a>
                      <div class="tkb-tools">
                        <a href="{{ $href }}" aria-label="Sửa tiết {{ $p->number }} {{ $dayNames[$d] }}" title="Sửa">✎</a>
                        <form method="POST" action="{{ route('admin.timetable.classes.clear') }}" data-confirm="Xóa tiết {{ $e->subject?->name }} ({{ $dayNames[$d] }}, tiết {{ $p->number }})?" data-confirm-title="Xóa tiết" data-confirm-ok="Xóa" data-confirm-danger="1">
                          @csrf @method('DELETE')
                          <input type="hidden" name="hk" value="{{ $semester->id }}">
                          <input type="hidden" name="lop" value="{{ $class->id }}">
                          <input type="hidden" name="tiet" value="{{ $p->id }}">
                          <input type="hidden" name="thu" value="{{ $d }}">
                          <button type="submit" aria-label="Xóa tiết {{ $p->number }} {{ $dayNames[$d] }}" title="Xóa">✕</button>
                        </form>
                      </div>
                    @else
                      <a class="adm-tt-empty {{ $active ? 'is-active' : '' }}" href="{{ $href }}" aria-label="Xếp tiết {{ $p->number }} {{ $dayNames[$d] }}"><svg class="i" aria-hidden="true"><use href="#a-plus"/></svg></a>
                    @endif
                  </td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>

    @if ($semesters->count() > 1)
      <details class="adm-card tkb-copy">
        <summary>Sao chép sang học kỳ khác</summary>
        <div class="adm-card-body">
          <p class="adm-muted small">Chỉ chép những lớp chưa có tiết nào ở học kỳ đích; lớp đã có thời khóa biểu được giữ nguyên.</p>
          <form method="POST" action="{{ route('admin.timetable.classes.copy') }}" class="adm-tt-copy" data-confirm="Sao chép thời khóa biểu?" data-confirm-title="Sao chép" data-confirm-ok="Sao chép">
            @csrf
            <input type="hidden" name="lop" value="{{ $class->id }}">
            <div>
              <label class="ds-label" for="from">Từ học kỳ</label>
              <select class="form-select" id="from" name="from">
                @foreach ($semesters as $s)<option value="{{ $s->id }}" @selected($semester->id === $s->id)>Học kỳ {{ $s->number }}</option>@endforeach
              </select>
            </div>
            <div>
              <label class="ds-label" for="to">Sang học kỳ</label>
              <select class="form-select" id="to" name="to">
                @foreach ($semesters as $s)<option value="{{ $s->id }}" @selected($semester->id !== $s->id && $loop->last)>Học kỳ {{ $s->number }}</option>@endforeach
              </select>
            </div>
            <div>
              <label class="ds-label" for="scope">Phạm vi</label>
              <select class="form-select" id="scope" name="scope">
                <option value="class">Chỉ lớp {{ $class->name }}</option>
                <option value="all">Tất cả các lớp</option>
              </select>
            </div>
            <button class="ds-btn ds-btn--primary" type="submit">Sao chép</button>
          </form>
        </div>
      </details>
    @endif
  @endif
@endif
</div>
@endsection
