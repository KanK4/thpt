@extends('layouts.admin')

@section('title', 'Sửa học sinh')

@section('content')
@include('admin.partials.credentials')
@php $isActive = $student->status === \App\Enums\StudentStatus::Active; @endphp

<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
    <div>
      <h1>{{ $student->full_name }}</h1>
      <p>Mã {{ $student->student_code }} · {{ $student->status->label() }} · Tài khoản học sinh {{ $student->user?->username ?? 'chưa có' }}, phụ huynh {{ $student->parentUser?->username ?? 'chưa có' }}</p>
    </div>
  </div>
  <div class="adm-banner-actions"><a class="ds-btn ds-btn--soft" href="{{ route('admin.students.manage.index') }}">Về danh sách</a></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <section class="adm-card adm-reveal h-100">
      <div class="adm-card-head"><h2>Thông tin</h2><span class="adm-muted small">Mã học sinh không đổi được.</span></div>
      <form class="adm-card-body row g-3" method="POST" action="{{ route('admin.students.manage.update', $student) }}">
        @csrf
        <div class="col-12">
          <label class="form-label" for="st-name">Họ tên</label>
          <input class="form-control @error('full_name') is-invalid @enderror" id="st-name" name="full_name" value="{{ old('full_name', $student->full_name) }}" maxlength="150" required>
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="st-dob">Ngày sinh</label>
          <input class="form-control @error('date_of_birth') is-invalid @enderror" type="date" id="st-dob" name="date_of_birth" value="{{ old('date_of_birth', $student->date_of_birth->toDateString()) }}" max="{{ now()->toDateString() }}" required>
        </div>
        <div class="col-sm-6">
          <label class="form-label" for="st-gender">Giới tính</label>
          <select class="form-select" id="st-gender" name="gender">
            <option value="">Không ghi</option>
            @foreach (['Nam', 'Nữ'] as $g)
              <option value="{{ $g }}" @selected(old('gender', $student->gender) === $g)>{{ $g }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-12">
          <label class="form-label" for="st-phone">Số điện thoại</label>
          <input class="form-control @error('phone') is-invalid @enderror" id="st-phone" name="phone" value="{{ old('phone', $student->phone) }}" maxlength="20" inputmode="tel">
        </div>
        <div class="col-12"><button class="ds-btn ds-btn--primary" type="submit">Lưu thay đổi</button></div>
      </form>
    </section>
  </div>

  <div class="col-lg-5 d-grid gap-3 align-content-start">
    <section class="adm-card adm-reveal">
      <div class="adm-card-head"><h2>Lớp đã học</h2><a class="small" href="{{ route('admin.classes.index') }}">Chuyển lớp</a></div>
      <ul class="adm-card-body list-unstyled mb-0 d-grid gap-2">
        @forelse ($history as $row)
          <li><strong>{{ $row->schoolClass?->name }}</strong> · {{ $row->academicYear?->name }}@if ($row->left_at) · rời lớp {{ $row->left_at->format('d/m/Y') }} @endif</li>
        @empty
          <li class="text-secondary">Chưa được xếp lớp.</li>
        @endforelse
      </ul>
    </section>

    <section class="adm-card adm-reveal">
      @if ($isActive)
        <div class="adm-card-head"><h2>Cho nghỉ học</h2></div>
        <form class="adm-card-body d-grid gap-3" method="POST" action="{{ route('admin.students.manage.withdraw', $student) }}"
              data-confirm="Cho {{ $student->full_name }} nghỉ học? Học sinh rời lớp, tài khoản học sinh và phụ huynh bị khóa. Điểm vẫn được giữ."
              data-confirm-title="Cho nghỉ học" data-confirm-ok="Cho nghỉ học" data-confirm-danger="1">
          @csrf
          <div>
            <label class="form-label" for="st-status">Lý do</label>
            <select class="form-select" id="st-status" name="status" required>
              <option value="{{ \App\Enums\StudentStatus::Transferred->value }}">Chuyển trường</option>
              <option value="{{ \App\Enums\StudentStatus::Dropped->value }}">Thôi học</option>
            </select>
          </div>
          <button class="ds-btn ds-btn--danger" type="submit">Cho nghỉ học</button>
        </form>
      @else
        <div class="adm-card-head"><h2>Cho đi học lại</h2></div>
        <form class="adm-card-body d-grid gap-3" method="POST" action="{{ route('admin.students.manage.restore', $student) }}"
              data-confirm="Cho {{ $student->full_name }} đi học lại? Tài khoản học sinh và phụ huynh được mở lại."
              data-confirm-title="Cho đi học lại" data-confirm-ok="Đồng ý">
          @csrf
          @if ($year !== null)
            <div>
              <label class="form-label" for="st-class">Xếp vào lớp ({{ $year->name }})</label>
              <select class="form-select @error('class_id') is-invalid @enderror" id="st-class" name="class_id" required>
                <option value="">Chọn lớp</option>
                @foreach ($classes as $class)
                  <option value="{{ $class->id }}" @selected($history->firstWhere('academic_year_id', $year->id)?->class_id === $class->id)>{{ $class->name }}</option>
                @endforeach
              </select>
            </div>
          @endif
          <button class="ds-btn ds-btn--primary" type="submit">Cho đi học lại</button>
        </form>
      @endif
    </section>
  </div>
</div>
<form method="POST" action="{{ route('admin.students.manage.reset', $student) }}" class="mt-3">
  @csrf <button class="ds-btn ds-btn--outline">Cấp lại mật khẩu học sinh</button>
</form>
@endsection
