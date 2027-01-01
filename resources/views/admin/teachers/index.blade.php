@extends('layouts.admin')

@section('title', 'Giáo viên')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-people.css') }}">
<script src="{{ asset('js/admin-people.js') }}" defer></script>
@endpush

@section('content')
@php
    $oldRows = old('teachers');
    $rows = is_array($oldRows) && $oldRows !== [] ? $oldRows : [0 => [], 1 => [], 2 => []];
    $nextIndex = (is_array($oldRows) && $oldRows !== []) ? (max(array_keys($oldRows)) + 1) : 3;
@endphp

<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>
    <div>
      <h1>Giáo viên</h1>
      <p>Thêm giáo viên mới, cấp lại mật khẩu khi quên, tạm khóa tài khoản khi giáo viên nghỉ. Tên đăng nhập là GV + mã giáo viên.</p>
    </div>
  </div>
  <div class="adm-banner-actions"><a class="ds-btn ds-btn--soft" href="#them">Thêm giáo viên</a> <a class="ds-btn ds-btn--soft" href="{{ route('admin.teacher-import.create') }}">Nhập từ Excel</a></div>
</div>

@include('admin.partials.credentials')

<div class="adm-stats mb-3" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="adm-stat adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $total }}">{{ $total }}</span><span class="adm-stat-lbl">Tổng giáo viên</span></span>
  </div>
  <div class="adm-stat adm-stat--ok adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-check"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $active }}">{{ $active }}</span><span class="adm-stat-lbl">Đang hoạt động</span></span>
  </div>
  <div class="adm-stat adm-stat--warn adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-lock"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $paused }}">{{ $paused }}</span><span class="adm-stat-lbl">Tạm khóa</span></span>
  </div>
</div>

<details id="them" class="adm-card adm-add mb-3" @if ($errors->has('teachers*') || is_array($oldRows)) open @endif>
  <summary class="adm-card-head"><h2>Thêm giáo viên</h2><span class="adm-muted small">Để trống dòng không dùng. Tối đa 100 dòng.</span></summary>
  <form class="adm-card-body d-grid gap-3" method="POST" action="{{ route('admin.teachers.store') }}">
    @csrf
    <div class="adm-formrows" data-rows-host data-next="{{ $nextIndex }}">
      <div class="adm-formrow adm-formrow--head" aria-hidden="true"><span>#</span><span>Mã giáo viên</span><span>Họ tên</span><span>Số điện thoại</span><span>Môn dạy</span><span></span></div>
      @foreach ($rows as $i => $row)
        <div class="adm-formrow" data-row>
          <span class="adm-formrow-n" aria-hidden="true">{{ $i + 1 }}</span>
          <input class="form-control @error("teachers.$i.teacher_code") is-invalid @enderror" name="teachers[{{ $i }}][teacher_code]" value="{{ $row['teacher_code'] ?? '' }}" maxlength="30" placeholder="VD: 0123" aria-label="Mã giáo viên dòng {{ $i + 1 }}" autocomplete="off">
          <input class="form-control" name="teachers[{{ $i }}][full_name]" value="{{ $row['full_name'] ?? '' }}" maxlength="150" placeholder="Nguyễn Văn A" aria-label="Họ tên dòng {{ $i + 1 }}" autocomplete="off">
          <input class="form-control" name="teachers[{{ $i }}][phone]" value="{{ $row['phone'] ?? '' }}" maxlength="20" inputmode="tel" placeholder="Không bắt buộc" aria-label="Số điện thoại dòng {{ $i + 1 }}" autocomplete="off">
          <select class="form-select" name="teachers[{{ $i }}][subject_id]" aria-label="Môn dạy dòng {{ $i + 1 }}">
            <option value="">Chọn môn dạy</option>
            @foreach ($subjects as $s) <option value="{{ $s->id }}" @selected((int) ($row['subject_id'] ?? 0) === $s->id)>{{ $s->name }}</option> @endforeach
          </select>
          <button type="button" class="adm-copy" data-remove-row aria-label="Xóa dòng {{ $i + 1 }}">×</button>
        </div>
      @endforeach
    </div>

    <template data-row-template>
      <div class="adm-formrow" data-row>
        <span class="adm-formrow-n" aria-hidden="true">__N__</span>
        <input class="form-control" name="teachers[__I__][teacher_code]" maxlength="30" placeholder="VD: 0123" aria-label="Mã giáo viên dòng __N__" autocomplete="off">
        <input class="form-control" name="teachers[__I__][full_name]" maxlength="150" placeholder="Nguyễn Văn A" aria-label="Họ tên dòng __N__" autocomplete="off">
        <input class="form-control" name="teachers[__I__][phone]" maxlength="20" inputmode="tel" placeholder="Không bắt buộc" aria-label="Số điện thoại dòng __N__" autocomplete="off">
        <select class="form-select" name="teachers[__I__][subject_id]" aria-label="Môn dạy dòng __N__">
            <option value="">Chọn môn dạy</option>
            @foreach ($subjects as $s) <option value="{{ $s->id }}">{{ $s->name }}</option> @endforeach
          </select>
          
        <button type="button" class="adm-copy" data-remove-row aria-label="Xóa dòng __N__">×</button>
      </div>
    </template>

    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="ds-btn ds-btn--soft" data-add-row>+ Thêm dòng</button>
      <button class="ds-btn ds-btn--primary" type="submit">Tạo tài khoản giáo viên</button>
    </div>
  </form>
</details>

<section class="adm-card adm-reveal">
  <div class="adm-card-head">
    <h2>Danh sách giáo viên</h2>
    <form method="GET" action="{{ route('admin.teachers.index') }}" class="adm-search" role="search">
      <input class="form-control form-control-sm" type="search" name="q" value="{{ $q }}" placeholder="Tìm theo tên hoặc mã" aria-label="Tìm giáo viên">
      <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit">Tìm</button>
    </form>
  </div>

  @if ($teachers->isEmpty())
    <p class="text-center text-secondary py-5 mb-0">{{ $q !== '' ? 'Không có giáo viên nào khớp "'.$q.'".' : 'Trường chưa có giáo viên nào.' }}</p>
  @else
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <caption class="visually-hidden">Danh sách giáo viên</caption>
        <thead>
          <tr>
            <th scope="col">Mã</th><th scope="col">Họ tên</th><th scope="col">Môn học</th><th scope="col">Tên đăng nhập</th>
            <th scope="col">Điện thoại</th><th scope="col">Phân công</th><th scope="col">Trạng thái</th><th scope="col">Đăng nhập gần nhất</th><th scope="col">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($teachers as $teacher)
            @php $user = $teacher->user; @endphp
            <tr data-href="{{ route('admin.teachers.edit', $teacher) }}">
              <td data-label="Mã">{{ $teacher->teacher_code }}</td>
              <td data-label="Họ tên"><span><strong data-avatar>{{ $teacher->full_name }}</strong></span></td>
              <td data-label="Môn học">{{ $teacher->subject?->name ?? '—' }}</td>
              <td data-label="Tên đăng nhập">{{ $user?->username ?? '—' }}</td>
              <td data-label="Điện thoại">{{ $teacher->phone ?: '—' }}</td>
              <td data-label="Phân công">{{ $teacher->teaching_assignments_count }} lớp-môn</td>
              <td data-label="Trạng thái">
                @if ($user === null)
                  <span class="ds-badge ds-badge--warn">Chưa có tài khoản</span>
                @elseif ($user->is_active)
                  <span class="ds-badge ds-badge--ok">Hoạt động</span>
                @else
                  <span class="ds-badge ds-badge--bad">Tạm khóa</span>
                @endif
              </td>
              <td data-label="Đăng nhập gần nhất">{{ $user?->last_login_at?->format('H:i d/m/Y') ?? 'Chưa đăng nhập' }}</td>
              <td data-label="Thao tác"><a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('admin.teachers.edit', $teacher) }}" aria-label="Xem và sửa {{ $teacher->full_name }}">Xem và sửa</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="adm-card-body pt-2">{{ $teachers->links('pagination::bootstrap-5') }}</div>
  @endif
</section>
@endsection
