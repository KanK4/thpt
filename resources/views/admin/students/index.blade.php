@extends('layouts.admin')

@section('title', 'Học sinh')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-people.css') }}">
<script src="{{ asset('js/admin-people.js') }}" defer></script>
@endpush

@section('content')
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
    <div>
      <h1>Học sinh</h1>
      <p>Thêm từng học sinh, sửa thông tin, cho nghỉ học và xuất danh sách. Thêm cả lớp một lần thì dùng trang Nhập học sinh.</p>
    </div>
  </div>
  <div class="adm-banner-actions">
    <a class="ds-btn ds-btn--soft" href="#them">Thêm học sinh</a>
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.students.import.create') }}">Nhập từ tệp</a>
  </div>
</div>

@include('admin.partials.credentials')

<div class="adm-stats mb-3" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="adm-stat adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $total }}">{{ $total }}</span><span class="adm-stat-lbl">Tổng hồ sơ</span></span>
  </div>
  <div class="adm-stat adm-stat--ok adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-check"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $active }}">{{ $active }}</span><span class="adm-stat-lbl">Đang học</span></span>
  </div>
  <div class="adm-stat adm-stat--warn adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-lock"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $left }}">{{ $left }}</span><span class="adm-stat-lbl">Không còn học</span></span>
  </div>
</div>

<details id="them" class="adm-card adm-add mb-3" @if ($errors->any() || $classes->isEmpty()) open @endif>
  <summary class="adm-card-head"><h2>Thêm một học sinh</h2><span class="adm-muted small">Tự tạo tài khoản HS + mã và PH + mã.</span></summary>
  @if ($classes->isEmpty())
    <p class="adm-card-body mb-0 text-secondary">Năm học hiện tại chưa có lớp nào. <a href="{{ route('admin.classes.index') }}">Tạo lớp trước</a>.</p>
  @else
    <form class="adm-card-body row g-3" method="POST" action="{{ route('admin.students.manage.store') }}">
      @csrf
      <div class="col-12"><h3 class="adm-group">Học sinh</h3></div>
      <div class="col-sm-6 col-lg-3">
        <label class="form-label" for="st-code">Mã học sinh</label>
        <input class="form-control @error('student_code') is-invalid @enderror" id="st-code" name="student_code" value="{{ old('student_code') }}" maxlength="30" autocomplete="off" required>
      </div>
      <div class="col-sm-6 col-lg-5">
        <label class="form-label" for="st-name">Họ tên</label>
        <input class="form-control @error('full_name') is-invalid @enderror" id="st-name" name="full_name" value="{{ old('full_name') }}" maxlength="150" autocomplete="off" required>
      </div>
      <div class="col-sm-6 col-lg-4">
        <label class="form-label" for="st-class">Lớp</label>
        <select class="form-select @error('class_id') is-invalid @enderror" id="st-class" name="class_id" required>
          <option value="">Chọn lớp</option>
          @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected((int) old('class_id') === $class->id)>{{ $class->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-sm-6 col-lg-3">
        <label class="form-label" for="st-dob">Ngày sinh</label>
        <input class="form-control @error('date_of_birth') is-invalid @enderror" type="date" id="st-dob" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ now()->toDateString() }}" required>
      </div>
      <div class="col-sm-6 col-lg-3">
        <label class="form-label" for="st-gender">Giới tính</label>
        <select class="form-select" id="st-gender" name="gender">
          <option value="">Không ghi</option>
          @foreach (['Nam', 'Nữ'] as $g)
            <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-sm-6 col-lg-3">
        <label class="form-label" for="st-phone">Số điện thoại</label>
        <input class="form-control @error('phone') is-invalid @enderror" id="st-phone" name="phone" value="{{ old('phone') }}" maxlength="20" inputmode="tel" placeholder="Không bắt buộc" autocomplete="off">
      </div>
      <div class="col-12 border-top pt-3"><h3 class="adm-group">Phụ huynh và liên hệ</h3></div>
      <div class="col-sm-6 col-lg-3">
        <label class="form-label" for="st-parent_name">Họ tên phụ huynh</label>
        <input class="form-control @error('parent_name') is-invalid @enderror" id="st-parent_name" name="parent_name" value="{{ old('parent_name') }}" maxlength="150" autocomplete="off">
      </div>
      <div class="col-sm-6 col-lg-3">
        <label class="form-label" for="st-parent_phone">SĐT phụ huynh</label>
        <input class="form-control @error('parent_phone') is-invalid @enderror" id="st-parent_phone" name="parent_phone" value="{{ old('parent_phone') }}" maxlength="20" autocomplete="off">
      </div>
      <div class="col-sm-6 col-lg-6">
        <label class="form-label" for="st-address">Địa chỉ</label>
        <input class="form-control @error('address') is-invalid @enderror" id="st-address" name="address" value="{{ old('address') }}" maxlength="255" autocomplete="off">
      </div>
      <div class="col-sm-6 col-lg-3 d-flex align-items-end">
        <button class="ds-btn ds-btn--primary w-100" type="submit">Thêm học sinh</button>
      </div>
    </form>
  @endif
</details>

<section class="adm-card adm-reveal">
  <div class="adm-card-head">
    <h2>Danh sách học sinh <span class="ds-badge">{{ $students->total() }}</span></h2>
    <a class="ds-btn ds-btn--outline ds-btn--sm" href="{{ route('admin.students.manage.export', request()->only('q', 'lop', 'tt')) }}">Xuất CSV</a>
  </div>

  <form method="GET" action="{{ route('admin.students.manage.index') }}" class="adm-card-body row g-2" role="search">
    <div class="col-12 col-md-5">
      <input class="form-control" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Tìm theo tên hoặc mã" aria-label="Tìm học sinh">
    </div>
    <div class="col-6 col-md-3">
      <select class="form-select" name="lop" aria-label="Lọc theo lớp" data-autosubmit>
        <option value="0">Mọi lớp</option>
        @foreach ($classes as $class)
          <option value="{{ $class->id }}" @selected($filters['lop'] === $class->id)>{{ $class->name }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-3">
      <select class="form-select" name="tt" aria-label="Lọc theo tình trạng" data-autosubmit>
        @foreach (\App\Enums\StudentStatus::cases() as $case)
          <option value="{{ $case->value }}" @selected($filters['tt'] === $case->value)>{{ $case->label() }}</option>
        @endforeach
        <option value="tat-ca" @selected($filters['tt'] === 'tat-ca')>Tất cả</option>
      </select>
    </div>
    <div class="col-12 col-md-1"><button class="ds-btn ds-btn--soft w-100" type="submit">Tìm</button></div>
  </form>

  @if ($students->isEmpty())
    <p class="text-center text-secondary py-5 mb-0">Không có học sinh nào khớp bộ lọc.</p>
  @else
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <caption class="visually-hidden">Danh sách học sinh</caption>
        <thead>
          <tr>
            <th scope="col">Mã</th><th scope="col">Họ tên</th><th scope="col">Lớp</th><th scope="col">Ngày sinh</th>
            <th scope="col">Giới tính</th><th scope="col">Tình trạng</th><th scope="col">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($students as $student)
            <tr data-href="{{ route('admin.students.manage.edit', $student) }}">
              <td data-label="Mã">{{ $student->student_code }}</td>
              <td data-label="Họ tên"><span><strong data-avatar>{{ $student->full_name }}</strong></span></td>
              <td data-label="Lớp">{{ $student->classStudents->first()?->schoolClass?->name ?? '—' }}</td>
              <td data-label="Ngày sinh">{{ $student->date_of_birth->format('d/m/Y') }}</td>
              <td data-label="Giới tính">{{ $student->gender ?: '—' }}</td>
              <td data-label="Tình trạng">
                <span class="ds-badge {{ $student->status === \App\Enums\StudentStatus::Active ? 'ds-badge--ok' : 'ds-badge--warn' }}">{{ $student->status->label() }}</span>
              </td>
              <td data-label="Thao tác">
                <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('admin.students.manage.edit', $student) }}" aria-label="Xem và sửa {{ $student->full_name }}">Xem và sửa</a>
                <a class="ds-btn ds-btn--outline ds-btn--sm" href="{{ route('student.dashboard', $student) }}" aria-label="Xem học tập của {{ $student->full_name }}">Học tập</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="adm-card-body pt-2">{{ $students->links('pagination::bootstrap-5') }}</div>
  @endif
</section>
@endsection
