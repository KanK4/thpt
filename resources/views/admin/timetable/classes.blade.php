@extends('layouts.admin')

@section('title', 'Thời khóa biểu lớp')

@section('content')
@php
    $q = fn (array $extra = []) => array_filter(['hk' => $semester?->id, 'lop' => $class?->id] + $extra);
@endphp

<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-sem"/></svg></span>
    <div>
      <h1>Thời khóa biểu lớp</h1>
      <p>Bấm vào một ô trong lưới để xếp hoặc đổi môn, giáo viên, phòng. Hệ thống tự chặn trùng giáo viên và trùng phòng.</p>
    </div>
  </div>
  <div class="adm-banner-actions">
    @if ($semester)
      <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.export', ['hk' => $semester->id]) }}">Xuất CSV</a>
    @endif
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.import') }}">Nhập từ CSV</a>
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
      <section class="adm-card adm-reveal mb-3 adm-tt-edit" id="sua" aria-labelledby="edit-h">
        <div class="adm-card-head">
          <h2 id="edit-h">{{ $entry ? 'Sửa' : 'Xếp' }} tiết {{ $period->number }} · {{ $dayNames[$slot['day']] }} · lớp {{ $class->name }}</h2>
          <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('admin.timetable.classes.index', $q()) }}">Đóng</a>
        </div>
        <div class="adm-card-body">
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
                <button class="ds-btn ds-btn--primary" type="submit">Lưu tiết</button>
              </div>
            </form>
            @if ($entry)
              <form method="POST" action="{{ route('admin.timetable.classes.clear') }}" class="mt-2" data-confirm="Bỏ tiết {{ $entry->subject?->name }} này khỏi thời khóa biểu?" data-confirm-title="Bỏ tiết" data-confirm-ok="Bỏ tiết">
                @csrf @method('DELETE')
                <input type="hidden" name="hk" value="{{ $semester->id }}">
                <input type="hidden" name="lop" value="{{ $class->id }}">
                <input type="hidden" name="tiet" value="{{ $period->id }}">
                <input type="hidden" name="thu" value="{{ $slot['day'] }}">
                <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit">Bỏ tiết này</button>
              </form>
            @endif
          @endif
        </div>
      </section>
    @endif

    <section class="adm-card adm-reveal mb-3" aria-label="Thời khóa biểu lớp {{ $class->name }}">
      <div class="adm-tablewrap">
        <table class="adm-tt" role="grid">
          <caption class="visually-hidden">Thời khóa biểu lớp {{ $class->name }}, học kỳ {{ $semester->number }}</caption>
          <thead>
            <tr>
              <th scope="col" class="adm-tt-corner">Tiết</th>
              @foreach ($days as $d)<th scope="col">{{ $dayNames[$d] }}</th>@endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($periods as $p)
              <tr>
                <th scope="row" class="adm-tt-period"><b>{{ $p->number }}</b><small>{{ substr((string) $p->start_time, 0, 5) }}</small></th>
                @foreach ($days as $d)
                  @php
                      $e = $entries->get($d.'-'.$p->id);
                      $href = route('admin.timetable.classes.index', $q(['thu' => $d, 'tiet' => $p->id])).'#sua';
                      $active = $slot && $slot['day'] === $d && $slot['period']->id === $p->id;
                  @endphp
                  <td>
                    @if ($e)
                      <a class="adm-tt-cell {{ $active ? 'is-active' : '' }}" href="{{ $href }}" style="--h: {{ ($e->subject_id * 47) % 360 }}" title="Sửa tiết này">
                        <b>{{ $e->subject?->name }}</b>
                        <small>{{ $e->teacher?->full_name }}</small>
                        @if ($e->room)<em>{{ $e->room->name }}</em>@endif
                      </a>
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
      <section class="adm-card adm-reveal" aria-labelledby="copy-h">
        <div class="adm-card-head"><h2 id="copy-h">Sao chép sang học kỳ khác</h2></div>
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
      </section>
    @endif
  @endif
@endif
@endsection
