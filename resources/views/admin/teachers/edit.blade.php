@extends('layouts.admin')

@section('title', 'Sửa giáo viên')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-people.css') }}">
<script src="{{ asset('js/admin-people.js') }}" defer></script>
@endpush

@section('content')
@include('admin.partials.credentials')
@php $user = $teacher->user; @endphp

<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>
    <div>
      <h1>{{ $teacher->full_name }}</h1>
      <p>Mã {{ $teacher->teacher_code }}, đang dạy {{ $teacher->teaching_assignments_count }} lớp-môn</p>
    </div>
  </div>
  <div class="adm-banner-actions"><a class="ds-btn ds-btn--soft" href="{{ route('admin.teachers.index') }}">Về danh sách</a></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <section class="adm-card adm-edit h-100">
      <div class="adm-card-head"><h2>Thông tin giáo viên</h2><span class="adm-muted small">Mã giáo viên không đổi được.</span></div>
      <form class="adm-card-body row g-3" data-dirty method="POST" action="{{ route('admin.teachers.update', $teacher) }}">
        @csrf
        <div class="col-12">
          <label class="form-label" for="gv-name">Họ tên</label>
          <input class="form-control" id="gv-name" name="full_name" value="{{ old('full_name', $teacher->full_name) }}" maxlength="150" required>
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="gv-dob">Ngày sinh</label>
          <input class="form-control" type="date" id="gv-dob" name="date_of_birth" value="{{ old('date_of_birth', $teacher->date_of_birth?->toDateString()) }}">
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="gv-gender">Giới tính</label>
          <select class="form-select" id="gv-gender" name="gender">
            <option value="">Không ghi</option>
            @foreach (['Nam', 'Nữ'] as $g)
              <option value="{{ $g }}" @selected(old('gender', $teacher->gender) === $g)>{{ $g }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <label class="form-label" for="gv-subject">Môn dạy</label>
          <select class="form-select" id="gv-subject" name="subject_id">
            <option value="">Chưa chọn</option>
            @foreach ($subjects as $s)
              <option value="{{ $s->id }}" @selected((int) old('subject_id', $teacher->subject_id) === $s->id)>{{ $s->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <label class="form-label" for="gv-phone">Số điện thoại</label>
          <input class="form-control" id="gv-phone" name="phone" value="{{ old('phone', $teacher->phone) }}" maxlength="20" inputmode="tel">
        </div>
        <div class="col-12">
          <label class="form-label" for="gv-address">Địa chỉ</label>
          <input class="form-control" id="gv-address" name="address" value="{{ old('address', $teacher->address) }}" maxlength="255">
        </div>
        <div class="col-12"><div class="adm-savebar"><span class="adm-dirty" role="status"></span><button class="ds-btn ds-btn--primary" type="submit">Lưu thay đổi</button></div></div>
      </form>
    </section>
  </div>

  <div class="col-lg-5">
    <section class="adm-card">
      <div class="adm-card-head"><h2>Tài khoản</h2></div>
      <div class="adm-card-body d-grid gap-3">
        @if ($user)
          <div class="adm-acc">
            <div>
              <strong>{{ $user->username }}</strong>
              <div class="small text-secondary">{{ $user->is_active ? 'Hoạt động' : 'Đang khóa' }}, {{ $user->last_login_at ? 'đăng nhập gần nhất '.$user->last_login_at->format('H:i d/m/Y') : 'chưa đăng nhập' }}</div>
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.teachers.reset', $teacher) }}" data-confirm="Cấp mật khẩu mới cho {{ $teacher->full_name }}? Mật khẩu cũ mất hiệu lực." data-confirm-title="Cấp lại mật khẩu" data-confirm-ok="Cấp lại">
              @csrf
              <button class="ds-btn ds-btn--primary ds-btn--sm" type="submit">Cấp lại mật khẩu</button>
            </form>
            <form method="POST" action="{{ route('admin.teachers.toggle', $teacher) }}" data-confirm="{{ $user->is_active ? 'Tạm khóa' : 'Mở lại' }} tài khoản của {{ $teacher->full_name }}?" data-confirm-title="Tài khoản giáo viên" data-confirm-ok="Đồng ý">
              @csrf
              <button class="ds-btn ds-btn--sm {{ $user->is_active ? 'ds-btn--danger' : 'ds-btn--soft' }}" type="submit">{{ $user->is_active ? 'Tạm khóa' : 'Mở lại' }}</button>
            </form>
          </div>
        @else
          <p class="mb-0 text-secondary">Giáo viên này chưa có tài khoản.</p>
        @endif
      </div>
    </section>
  </div>
</div>
@endsection
