@extends('layouts.teacher')

@section('title', 'Nhập điểm')

@section('content')
<div class="tch-hero-banner tch-hero-compact">
  <div>
    <span class="tch-hero-kicker">
      <svg width="13" height="13" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
        <path fill="currentColor" d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/>
        <path fill="currentColor" d="M10.97 4.97a.235.235 0 0 0-.02.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05z"/>
      </svg>
      Phân công chuyên môn
    </span>
    <h1 class="tch-hero-title">Nhập điểm học tập</h1>
    <p class="tch-hero-desc">
      Xin chào <strong>{{ $teacher->full_name }}</strong>. Danh sách lớp và môn bạn được phân công trong năm học hiện tại.
    </p>
  </div>

  <div class="tch-hero-stat" aria-label="Tổng số lớp được phân công">
    <span class="tch-hero-stat-num">{{ $assignments->count() }}</span>
    <span class="tch-hero-stat-label">Lớp phụ trách</span>
  </div>
</div>

@php
    $tickIcon = '<svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.267.267 0 0 1 .02-.022z"/></svg>';
@endphp
<div class="tch-card tch-card-flush">
  <div class="tch-card-header">
    <div class="tch-card-header-text">
      <h2 class="tch-card-header-title">
        <svg width="18" height="18" viewBox="0 0 16 16" class="text-primary" aria-hidden="true" focusable="false">
          <path fill="currentColor" d="M1 2.828c.885-.37 2.154-.769 3.388-.893 1.33-.134 2.458.063 3.112.752v9.746c-.935-.53-2.12-.603-3.213-.493-1.18.12-2.37.461-3.287.811V2.828zm7.5-.141c.654-.689 1.782-.886 3.112-.752 1.234.124 2.503.523 3.388.893v9.923c-.918-.35-2.107-.692-3.287-.81-1.094-.111-2.278-.039-3.213.492V2.687zM8 1.783C7.015.936 5.587.81 4.287.94c-1.514.153-3.042.672-3.994 1.105A.5.5 0 0 0 0 2.5v11a.5.5 0 0 0 .707.455c.882-.4 2.303-.881 3.68-1.02 1.409-.142 2.59.087 3.223.877a.5.5 0 0 0 .78 0c.633-.79 1.814-1.019 3.222-.877 1.378.139 2.8.62 3.681 1.02A.5.5 0 0 0 16 13.5v-11a.5.5 0 0 0-.293-.455c-.952-.433-2.48-.952-3.994-1.105C10.413.809 8.985.936 8 1.783z"/>
        </svg>
        <span>Danh sách lớp giảng dạy</span>
      </h2>
      <p class="tch-card-header-sub">Chọn một lớp để mở sổ điểm điện tử</p>
    </div>
    <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.progress.index') }}">Tiến độ nhập điểm và so sánh các lớp</a>
  </div>

  @if ($assignments->isEmpty())
    <div class="text-center py-5">
      <p class="mb-0 text-secondary fw-medium">Bạn chưa có phân công dạy nào trong năm học hiện tại.</p>
    </div>
  @else
    <div class="tch-assign-toolbar" data-assign-toolbar hidden>
      <label class="tch-assign-search">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <span class="visually-hidden">Tìm lớp hoặc môn</span>
        <input type="search" class="tch-assign-input" data-assign-search placeholder="Tìm lớp hoặc môn..." autocomplete="off">
      </label>
      <div class="tch-assign-chips" role="group" aria-label="Lọc theo khối" data-assign-chips></div>
      <span class="tch-assign-count" data-assign-count role="status" aria-live="polite"></span>
    </div>

    <div class="tch-assign-wrap" data-assign-wrap>
    <div class="table-responsive tch-assign-scroll" data-assign-scroll role="region" tabindex="0" aria-label="Danh sách lớp giảng dạy, cuộn để xem thêm">
      <table class="table align-middle mb-0 tch-assignment-table">
        <caption class="visually-hidden">Danh sách lớp và môn được phân công</caption>
        <thead>
          <tr>
            <th scope="col" class="tch-col-class">Lớp</th>
            <th scope="col" class="tch-col-grade">Khối</th>
            <th scope="col" class="tch-col-subject">Môn</th>
            <th scope="col" class="tch-col-type">Loại môn</th>
            <th scope="col" class="tch-col-actions">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($assignments as $assignment)
            <tr style="--i:{{ $loop->index }}" data-grade="{{ $assignment->schoolClass->grade_level }}" data-search="{{ mb_strtolower($assignment->schoolClass->name.' '.$assignment->subject->name) }}">
              <th scope="row" class="tch-col-class">
                <div class="tch-class-tile">
                  <span class="tch-class-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 16 16" focusable="false">
                      <path fill="currentColor" d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1H7zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>
                      <path fill="currentColor" fill-rule="evenodd" d="M5.216 14A2.238 2.238 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.325 6.325 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1h4.216z"/>
                      <path fill="currentColor" d="M4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z"/>
                    </svg>
                  </span>
                  <span class="tch-class-name">{{ $assignment->schoolClass->name }}</span>
                </div>
              </th>
              <td class="tch-col-grade">
                <span class="tch-grade-badge">Khối {{ $assignment->schoolClass->grade_level }}</span>
              </td>
              <td class="tch-col-subject">
                <span class="tch-subject-cell">
                  <span class="tch-subject-dot" aria-hidden="true"></span>
                  <span>{{ $assignment->subject->name }}</span>
                </span>
              </td>
              <td class="tch-col-type tch-cell-type">
                <span class="tch-type-badge">
                  {!! $tickIcon !!}
                  {{ $assignment->subject->type->label() }}
                </span>
              </td>
              <td class="tch-col-actions tch-cell-actions">
                <div class="tch-actions">
                  <a class="btn btn-primary tch-act tch-act-main" href="{{ route('teacher.scores.show', $assignment) }}">
                    <span>Mở bảng điểm</span>
                    <span class="visually-hidden"> lớp {{ $assignment->schoolClass->name }} môn {{ $assignment->subject->name }}</span>
                    <svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                      <path fill="currentColor" fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/>
                    </svg>
                  </a>
                    @if ($assignment->subject->type === \App\Enums\SubjectType::Commented)
                      <a class="btn btn-sm btn-success tch-act" href="{{ route('teacher.subject.outcomes', $assignment) }}">Đạt / Chưa đạt</a>
                    @endif
                    <a class="btn btn-sm btn-outline-primary tch-act" href="{{ route('teacher.subject.stats', $assignment) }}">
                      <span>Thống kê</span>
                      <span class="visually-hidden"> lớp {{ $assignment->schoolClass->name }} môn {{ $assignment->subject->name }}</span>
                    </a>
                    <a class="btn btn-sm btn-outline-primary tch-act" href="{{ route('teacher.subject.announce', $assignment) }}">
                      <span>Gửi thông báo</span>
                      <span class="visually-hidden"> lớp {{ $assignment->schoolClass->name }} môn {{ $assignment->subject->name }}</span>
                    </a>
                    <a class="btn btn-sm btn-outline-primary tch-act" href="{{ route('teacher.subject.export', $assignment) }}">
                      <span>Xuất CSV</span>
                      <span class="visually-hidden"> lớp {{ $assignment->schoolClass->name }} môn {{ $assignment->subject->name }}</span>
                    </a>
                    <a class="btn btn-sm btn-outline-primary tch-act" href="{{ route('teacher.subject.comments', $assignment) }}">
                      <span>Nhận xét môn</span>
                      <span class="visually-hidden"> lớp {{ $assignment->schoolClass->name }} môn {{ $assignment->subject->name }}</span>
                    </a>
                    <a class="btn btn-sm btn-outline-primary tch-act" href="{{ route('teacher.subject.attendance', $assignment) }}">
                      <span>Điểm danh tiết</span>
                      <span class="visually-hidden"> lớp {{ $assignment->schoolClass->name }} môn {{ $assignment->subject->name }}</span>
                    </a>
                    <a class="btn btn-sm btn-outline-primary tch-act" href="{{ route('teacher.subject.history', $assignment) }}">
                      <span>Lịch sử sửa điểm</span>
                      <span class="visually-hidden"> lớp {{ $assignment->schoolClass->name }} môn {{ $assignment->subject->name }}</span>
                    </a>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    </div>
    <p class="tch-assign-empty text-secondary" data-assign-empty role="status" hidden>Không có lớp nào khớp với bộ lọc.</p>
  @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/teacher-scores-index.js') }}" defer></script>
@endpush
