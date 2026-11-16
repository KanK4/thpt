@extends('layouts.admin')

@section('title', 'Khóa điểm học kỳ')

@section('content')
@php
    $reasonMin = \App\Services\Scores\ScorePublishService::REASON_MIN;
    $reasonMax = \App\Services\Scores\ScorePublishService::REASON_MAX;
@endphp

<div class="tch-card mb-3">
  <h1 class="h4 fw-bold mb-2">Khóa điểm học kỳ</h1>
  <p class="mb-0 text-secondary">
    Học kỳ đã khóa thì không ai nhập, sửa, xóa, công bố hay thu hồi điểm. Khóa không tự công bố điểm nháp.
    Muốn sửa lại, phải mở khóa và nêu lý do (việc khóa và mở khóa đều được ghi vào nhật ký).
  </p>
</div>

@if ($semesters->isEmpty())
  <div class="tch-card text-center py-5"><p class="mb-0 text-secondary">Trường chưa có học kỳ nào.</p></div>
@else
  <div class="tch-card tch-card-flush">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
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
            @endphp
            <tr>
              <th scope="row">
                {{ $semester->academicYear->name }}
                @if ($semester->academicYear->is_current)
                  <span class="badge text-bg-primary">Đang chạy</span>
                @endif
              </th>
              <td>Học kỳ {{ $semester->number }}</td>
              <td>{{ $semester->start_date->format('d/m/Y') }} – {{ $semester->end_date->format('d/m/Y') }}</td>
              <td>
                @if ($semester->isLocked())
                  Đã khóa lúc {{ $semester->grades_locked_at->format('H:i d/m/Y') }}
                @else
                  Đang mở
                @endif
              </td>
              <td>{{ $drafts[$semester->id] ?? 0 }}</td>
              <td class="text-end">
                @if ($semester->isLocked())
                  <form class="d-flex gap-2 justify-content-end" method="POST" action="{{ route('admin.semesters.unlock', $semester) }}">
                    @csrf
                    <input class="form-control form-control-sm w-auto" type="text" name="reason"
                           minlength="{{ $reasonMin }}" maxlength="{{ $reasonMax }}" required
                           placeholder="Lý do mở khóa" aria-label="Lý do mở khóa {{ $what }}">
                    <button class="btn btn-sm btn-outline-primary" type="submit" aria-label="Mở khóa điểm {{ $what }}">Mở khóa</button>
                  </form>
                @else
                  <form method="POST" action="{{ route('admin.semesters.lock', $semester) }}">
                    @csrf
                    <button class="btn btn-sm btn-primary" type="submit" aria-label="Khóa điểm {{ $what }}">Khóa điểm</button>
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
