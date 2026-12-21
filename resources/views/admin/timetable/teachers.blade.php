@extends('layouts.admin')

@section('title', 'Thời khóa biểu giáo viên')

@section('content')
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-clock"/></svg></span>
    <div>
      <h1>Thời khóa biểu giáo viên</h1>
      <p>Tự tổng hợp từ thời khóa biểu lớp. Bấm vào một tiết để sửa ở trang lớp.</p>
    </div>
  </div>
  <div class="adm-banner-actions">
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.import') }}">Nhập từ CSV</a>
    <button type="button" class="ds-btn ds-btn--soft" data-print>In lịch</button>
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
    <div class="alert alert-danger" role="alert">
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

  <section class="adm-card adm-reveal" id="tkb-gv" aria-label="Lịch dạy của {{ $teacher->full_name }}">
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
      <div class="adm-tablewrap">
        <table class="adm-tt">
          <thead>
            <tr>
              <th scope="col" class="adm-tt-corner">Tiết</th>
              @foreach ($days as $d) <th scope="col">{{ $dayNames[$d] }}</th> @endforeach
            </tr>
          </thead>
          <tbody>
            @foreach ($periods as $p)
              <tr>
                <th scope="row" class="adm-tt-period"><b>{{ $p->number }}</b><small>{{ substr((string) $p->start_time, 0, 5) }}</small></th>
                @foreach ($days as $d)
                  <td>
                    @foreach ($cells->get($d.'-'.$p->id, []) as $e)
                      <a class="adm-tt-cell" data-lop="{{ $e->schoolClass?->name }}" style="--h: {{ ($e->class_id * 67) % 360 }}"
                         href="{{ route('admin.timetable.classes.index', ['hk' => $semester->id, 'lop' => $e->class_id, 'thu' => $d, 'tiet' => $p->id]) }}#sua">
                        <b>Lớp {{ $e->schoolClass?->name }}</b>
                        <small>{{ $e->subject?->name }}</small>
                        @if ($e->room) <em>{{ $e->room->name }}</em> @endif
                      </a>
                    @endforeach
                  </td>
                @endforeach
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
@endif
@endsection
