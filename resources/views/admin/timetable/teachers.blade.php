@extends('layouts.admin')

@section('title', 'Thời khóa biểu giáo viên')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-timetable.css') }}">
<script src="{{ asset('js/admin-timetable.js') }}" defer></script>
@endpush

@section('content')
<div class="tkb tkb--teacher">
<div class="tkb-head">
  <div>
    <h1>Thời khóa biểu giáo viên</h1>
    <p>Tự tổng hợp từ thời khóa biểu lớp. Bấm vào một tiết để sửa ở trang lớp.</p>
  </div>
  <div class="tkb-actions">
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.index') }}">Xếp lịch ở TKB lớp</a>
    <button type="button" class="ds-btn ds-btn--primary" data-print>In lịch</button>
  </div>
</div>

@if ($semesters->isEmpty() || $teachers->isEmpty())
  <div class="adm-card"><p class="adm-empty">Cần có học kỳ và giáo viên trước khi xem lịch dạy.</p></div>
@else
  <form method="GET" action="{{ route('admin.timetable.teachers.index') }}" class="adm-card adm-reveal mb-3">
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
        <label class="ds-label" for="gv">Giáo viên</label>
        <select class="form-select" id="gv" name="gv" data-autosubmit>
          @foreach ($teachers as $t)
            <option value="{{ $t->id }}" @selected($teacher?->id === $t->id)>{{ $t->full_name }} ({{ $t->teacher_code }})</option>
          @endforeach
        </select>
      </div>
      <div class="adm-tt-count"><b>{{ $total }}</b><span>tiết / tuần</span></div>
      <noscript><button class="ds-btn ds-btn--primary" type="submit">Xem</button></noscript>
    </div>
  </form>

  @if ($conflicts->isNotEmpty())
    <div class="alert alert-danger" role="alert" data-stay>
      <strong>Cảnh báo trùng tiết ({{ $conflicts->count() }})</strong>
      <ul class="mb-0">
        @foreach ($conflicts as $group)
          <li>{{ $group->first()->teacher?->full_name }}: {{ $dayNames[$group->first()->day_of_week] }}, tiết {{ $group->first()->period?->number }}, lớp {{ $group->pluck('schoolClass.name')->join(', ') }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if ($missing->isNotEmpty())
    <div class="alert alert-warning">
      <strong>Đã phân công nhưng chưa xếp tiết:</strong>
      {{ $missing->map(fn ($a) => $a->subject?->name.' lớp '.$a->schoolClass?->name)->join('; ') }}
    </div>
  @endif

  <section class="adm-card tkb-board" id="tkb-gv" aria-label="Lịch dạy của {{ $teacher->full_name }}">
    <div class="adm-card-head">
      <h2>{{ $teacher->full_name }}, học kỳ {{ $semester->number }}</h2>
      <div class="adm-tt-chips">
        @foreach ($classNames as $name)
          <button type="button" class="adm-tt-chip" data-lop="{{ $name }}" aria-pressed="false">{{ $name }}</button>
        @endforeach
      </div>
    </div>
    @if ($total === 0)
      <p class="adm-empty">Giáo viên này chưa có tiết dạy trong học kỳ đã chọn.</p>
    @else
      @php $today = now()->dayOfWeekIso; @endphp
      <div class="tkb-days" role="group" aria-label="Chọn ngày">
        @foreach ($days as $d)
          <button type="button" data-day="{{ $d }}" @if($d === $today) data-today @endif>{{ $dayNames[$d] }}</button>
        @endforeach
      </div>
      <div class="tkb-scroll">
        <table class="adm-tt">
          <thead>
            <tr>
              <th scope="col" class="adm-tt-corner">Tiết</th>
              @foreach ($days as $d)
                <th scope="col" data-col="{{ $d }}" @class(['is-today' => $d === $today])>{{ $dayNames[$d] }}
                  <small>{{ $periods->sum(fn ($p) => count($cells->get($d.'-'.$p->id, []))) }} tiết</small></th>
              @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($periods->groupBy(fn ($p) => substr((string) $p->start_time, 0, 5) < '12:00' ? 'Buổi sáng' : 'Buổi chiều') as $session => $rows)
              @php $busy = $rows->contains(fn ($p) => collect($days)->contains(fn ($d) => $cells->has($d.'-'.$p->id))); @endphp
              <tr class="tkb-session"><th colspan="{{ count($days) + 1 }}" scope="colgroup"><span>{{ $session }}{{ $busy ? '' : ': không có tiết dạy' }}</span></th></tr>
              @foreach ($busy ? $rows : [] as $p)
                <tr>
                  <th scope="row" class="adm-tt-period"><b>{{ $p->number }}</b><small>{{ substr((string) $p->start_time, 0, 5) }}</small></th>
                  @foreach ($days as $d)
                    <td data-col="{{ $d }}">
                      @forelse ($cells->get($d.'-'.$p->id, []) as $e)
                        <a class="adm-tt-cell" data-lop="{{ $e->schoolClass?->name }}" style="--h: {{ ($e->class_id * 67) % 360 }}"
                           href="{{ route('admin.timetable.classes.index', ['hk' => $semester->id, 'lop' => $e->class_id, 'thu' => $d, 'tiet' => $p->id]) }}#sua">
                          <b>Lớp {{ $e->schoolClass?->name }}</b>
                          <small>{{ $e->subject?->name }}</small>
                          @if ($e->room) <em>{{ $e->room->name }}</em> @endif
                        </a>
                      @empty
                        <div class="tkb-blank"></div>
                      @endforelse
                    </td>
                  @endforeach
                </tr>
              @endforeach
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
@endif
</div>
@endsection
