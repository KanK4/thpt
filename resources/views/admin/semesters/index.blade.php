@extends('layouts.admin')

@section('title', 'Khóa điểm học kỳ')

@section('content')
<link rel="stylesheet" href="{{ asset('css/extras.css') }}">
@php
    $reasonMin = \App\Services\Scores\ScorePublishService::REASON_MIN;
    $reasonMax = \App\Services\Scores\ScorePublishService::REASON_MAX;
    $runningShown = false;
    $totalCount = $semesters->count();
    $lockedCount = $semesters->filter(fn ($s) => $s->isLocked())->count();
    $openCount = $totalCount - $lockedCount;
    $draftTotal = (int) collect($drafts)->sum();
    $byYear = $semesters->groupBy('academic_year_id');
@endphp

<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-lock"/></svg></span>
    <div>
      <h1>Khóa điểm học kỳ</h1>
      <p>
        Học kỳ đã khóa thì không ai nhập, sửa, xóa, công bố hay thu hồi điểm. Khóa không tự công bố điểm nháp.
        Muốn sửa lại, phải mở khóa và nêu lý do (việc khóa và mở khóa đều được ghi vào nhật ký).
      </p>
    </div>
  </div>
</div>

@if ($semesters->isEmpty())
  <div class="tch-card text-center py-5"><p class="mb-0 text-secondary">Trường chưa có học kỳ nào.</p></div>
@else
  <div class="adm-stats mb-3" aria-label="Tóm tắt học kỳ">
    <div class="adm-stat adm-reveal">
      <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-sem"/></svg></span>
      <span><span class="adm-stat-num" data-count="{{ $totalCount }}">{{ $totalCount }}</span><span class="adm-stat-lbl">Tổng số học kỳ</span></span>
    </div>
    <div class="adm-stat adm-stat--ok adm-reveal">
      <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-unlock"/></svg></span>
      <span><span class="adm-stat-num" data-count="{{ $openCount }}">{{ $openCount }}</span><span class="adm-stat-lbl">Đang cho nhập điểm</span></span>
    </div>
    <div class="adm-stat adm-stat--bad adm-reveal">
      <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-lock"/></svg></span>
      <span><span class="adm-stat-num" data-count="{{ $lockedCount }}">{{ $lockedCount }}</span><span class="adm-stat-lbl">Đã khóa điểm</span></span>
    </div>
    <div class="adm-stat adm-stat--warn adm-reveal">
      <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-draft"/></svg></span>
      <span><span class="adm-stat-num" data-count="{{ $draftTotal }}">{{ $draftTotal }}</span><span class="adm-stat-lbl">Điểm nháp chưa công bố</span></span>
    </div>
  </div>

  <div class="adm-chips mb-3" role="group" aria-label="Lọc học kỳ theo trạng thái" data-filter-group="sem-list">
    <button type="button" class="adm-chip" data-filter="all" aria-pressed="true">Tất cả <small>{{ $totalCount }}</small></button>
    <button type="button" class="adm-chip" data-filter="open" aria-pressed="false">Đang mở <small>{{ $openCount }}</small></button>
    <button type="button" class="adm-chip" data-filter="locked" aria-pressed="false">Đã khóa <small>{{ $lockedCount }}</small></button>
  </div>

  <div id="sem-list" class="d-grid gap-3">
    @foreach ($byYear as $yearSemesters)
      @php $year = $yearSemesters->first()->academicYear; @endphp
      <section class="adm-card adm-reveal" aria-label="Năm học {{ $year->name }}">
        <div class="adm-card-head">
          <h2>
            Năm học {{ $year->name }}
            @if ($year->is_current && ! $runningShown)
              @php $runningShown = true; @endphp
              <span class="ds-badge">Đang chạy</span>
            @endif
          </h2>
          <span class="adm-muted small">{{ $yearSemesters->count() }} học kỳ</span>
        </div>

        @foreach ($yearSemesters as $semester)
          @php
              $what = 'học kỳ '.$semester->number.' năm học '.$semester->academicYear->name;
              $draftCount = $drafts[$semester->id] ?? 0;
              $span = max(1, $semester->start_date->diffInDays($semester->end_date));
              $pct = (int) max(0, min(100, round($semester->start_date->diffInDays(now(), false) / $span * 100)));
          @endphp
          <div class="adm-sem" data-state="{{ $semester->isLocked() ? 'locked' : 'open' }}">
            <div>
              <div class="adm-sem-title">Học kỳ {{ $semester->number }}</div>
              <div class="adm-sem-time">{{ $semester->start_date->format('d/m/Y') }} – {{ $semester->end_date->format('d/m/Y') }}</div>
              <div class="adm-timebar" role="img" aria-label="Đã qua {{ $pct }}% thời gian học kỳ"><span data-pct="{{ $pct }}"></span></div>
            </div>

            <div class="adm-sem-badges">
              @if ($semester->isLocked())
                <span class="ds-badge ds-badge--bad">Đã khóa</span>
                <small>lúc {{ $semester->grades_locked_at->format('H:i d/m/Y') }}</small>
              @else
                <span class="ds-badge ds-badge--ok">Đang mở</span>
              @endif
              @if ($draftCount > 0)
                <span class="ds-badge ds-badge--warn">{{ $draftCount }} điểm nháp</span>
              @else
                <small>Không có điểm nháp</small>
              @endif
            </div>

            <div class="adm-sem-act">
              @if ($semester->isLocked())
                <form method="POST" action="{{ route('admin.semesters.unlock', $semester) }}"
                      data-confirm="Mở khóa {{ $what }}? Giáo viên sẽ nhập, sửa và công bố điểm trở lại. Lý do mở khóa được ghi vào nhật ký."
                      data-confirm-title="Mở khóa điểm" data-confirm-ok="Mở khóa">
                  @csrf
                  <div class="adm-reason">
                    <input class="form-control form-control-sm" type="text" name="reason"
                           minlength="{{ $reasonMin }}" maxlength="{{ $reasonMax }}" required
                           placeholder="Lý do mở khóa" aria-label="Lý do mở khóa {{ $what }}">
                    <span class="adm-reason-count" aria-hidden="true"></span>
                  </div>
                  <button class="ds-btn ds-btn--outline ds-btn--sm" type="submit" aria-label="Mở khóa điểm {{ $what }}">Mở khóa</button>
                </form>
              @else
                <form method="POST" action="{{ route('admin.semesters.lock', $semester) }}"
                      data-confirm="Khóa điểm {{ $what }}? Sau khi khóa, không ai nhập, sửa, xóa, công bố hay thu hồi được điểm.@if ($draftCount > 0) Hiện còn {{ $draftCount }} điểm nháp chưa công bố.@endif"
                      data-confirm-title="Khóa điểm" data-confirm-ok="Khóa điểm" data-confirm-danger="1">
                  @csrf
                  <button class="ds-btn ds-btn--primary ds-btn--sm" type="submit" aria-label="Khóa điểm {{ $what }}">Khóa điểm</button>
                </form>
              @endif
            </div>

            @if (isset($draftRows[$semester->id]))
              <details class="dr">
                <summary>Xem lớp, môn, giáo viên chưa công bố ({{ $draftRows[$semester->id]->count() }} dòng)</summary>
                <div class="adm-tablewrap">
                  <table class="adm-table adm-table--cards" aria-label="Điểm nháp {{ $what }}">
                    <thead><tr><th scope="col">Lớp</th><th scope="col">Môn</th><th scope="col">Giáo viên</th><th scope="col">Điểm nháp</th></tr></thead>
                    <tbody>
                      @foreach ($draftRows[$semester->id] as $row)
                        <tr>
                          <td data-label="Lớp">{{ $row->class_name }}</td>
                          <td data-label="Môn">{{ $row->subject_name }}</td>
                          <td data-label="Giáo viên">{{ $row->teacher_name ?? 'Chưa phân công' }}</td>
                          <td data-label="Điểm nháp">{{ $row->total }}</td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </details>
            @endif
          </div>
        @endforeach
      </section>
    @endforeach
  </div>
@endif
@endsection
