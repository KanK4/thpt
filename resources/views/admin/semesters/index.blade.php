@extends('layouts.admin')

@section('title', 'Khóa điểm học kỳ')

@section('content')
@php
    $reasonMin = \App\Services\Scores\ScorePublishService::REASON_MIN;
    $reasonMax = \App\Services\Scores\ScorePublishService::REASON_MAX;
    $runningShown = false;
@endphp

<div class="ds-banner mb-3">
  <div>
    <h1>Khóa điểm học kỳ</h1>
    <p>
      Học kỳ đã khóa thì không ai nhập, sửa, xóa, công bố hay thu hồi điểm. Khóa không tự công bố điểm nháp.
      Muốn sửa lại, phải mở khóa và nêu lý do (việc khóa và mở khóa đều được ghi vào nhật ký).
    </p>
  </div>
</div>

@if ($semesters->isEmpty())
  <div class="tch-card text-center py-5"><p class="mb-0 text-secondary">Trường chưa có học kỳ nào.</p></div>
@else
  <div class="tch-card tch-card-flush">
    <div class="table-responsive">
      <table class="table align-middle mb-0 tch-assignment-table">
        <caption class="visually-hidden">Danh sách học kỳ của trường</caption>
        <thead>
          <tr>
            <th scope="col">Năm học</th>
            <th scope="col">Học kỳ</th>
            <th scope="col">Thời gian</th>
            <th scope="col">Trạng thái</th>
            <th scope="col">Điểm nháp</th>
            <th scope="col" class="text-end">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($semesters as $semester)
            @php
                $what = 'học kỳ '.$semester->number.' năm học '.$semester->academicYear->name;
                $draftCount = $drafts[$semester->id] ?? 0;
            @endphp
            <tr>
              <th scope="row">
                {{ $semester->academicYear->name }}
                @if ($semester->academicYear->is_current && ! $runningShown)
                  @php $runningShown = true; @endphp
                  <span class="ds-badge ms-1">Đang chạy</span>
                @endif
              </th>
              <td>Học kỳ {{ $semester->number }}</td>
              <td>{{ $semester->start_date->format('d/m/Y') }} – {{ $semester->end_date->format('d/m/Y') }}</td>
              <td>
                @if ($semester->isLocked())
                  <span class="ds-badge ds-badge--bad">Đã khóa</span>
                  <small class="d-block text-secondary mt-1">lúc {{ $semester->grades_locked_at->format('H:i d/m/Y') }}</small>
                @else
                  <span class="ds-badge ds-badge--ok">Đang mở</span>
                @endif
              </td>
              <td>
                @if ($draftCount > 0)
                  <span class="ds-badge ds-badge--warn">{{ $draftCount }} điểm nháp</span>
                @else
                  <span class="text-secondary">Không có</span>
                @endif
              </td>
              <td class="text-end">
                @if ($semester->isLocked())
                  <form class="d-flex gap-2 justify-content-end" method="POST" action="{{ route('admin.semesters.unlock', $semester) }}">
                    @csrf
                    <input class="form-control form-control-sm w-auto" type="text" name="reason"
                           minlength="{{ $reasonMin }}" maxlength="{{ $reasonMax }}" required
                           placeholder="Lý do mở khóa" aria-label="Lý do mở khóa {{ $what }}">
                    <button class="ds-btn ds-btn--outline ds-btn--sm" type="submit" aria-label="Mở khóa điểm {{ $what }}">Mở khóa</button>
                  </form>
                @else
                  <form method="POST" action="{{ route('admin.semesters.lock', $semester) }}">
                    @csrf
                    <button class="ds-btn ds-btn--primary ds-btn--sm" type="submit" aria-label="Khóa điểm {{ $what }}">Khóa điểm</button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif
@endsection