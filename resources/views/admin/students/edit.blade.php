@extends('layouts.admin')

@section('title', 'Sửa học sinh')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-people.css') }}">
<script src="{{ asset('js/admin-people.js') }}" defer></script>
@endpush

@section('content')
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Xem hồ sơ học tập">
  @foreach (['student.dashboard' => 'Tổng quan học tập', 'student.scores' => 'Điểm', 'student.attendance' => 'Chuyên cần', 'student.leave' => 'Đơn xin nghỉ'] as $name => $label)
    <a class="ds-btn ds-btn--outline ds-btn--sm" href="{{ route($name, $student) }}">{{ $label }}</a>
  @endforeach
</nav>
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
    <section class="adm-card adm-edit h-100">
      <div class="adm-card-head"><h2>Học sinh và phụ huynh</h2><span class="adm-muted small">Mã học sinh không đổi được.</span></div>
      <form class="adm-card-body row g-3" data-dirty method="POST" action="{{ route('admin.students.manage.update', $student) }}">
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
        <div class="col-12 border-top pt-3"><h3 class="h6 fw-bold mb-0">Phụ huynh</h3></div>
        @foreach ([['parent_name', 'Họ tên phụ huynh', $student->parentUser?->full_name, 150, 'col-sm-7'], ['parent_phone', 'SĐT phụ huynh', $student->parent_phone, 20, 'col-sm-5'], ['address', 'Địa chỉ', $student->address, 255, 'col-12']] as [$field, $label, $value, $max, $col])
          <div class="{{ $col }}">
            <label class="form-label" for="st-{{ $field }}">{{ $label }}</label>
            <input class="form-control @error($field) is-invalid @enderror" id="st-{{ $field }}" name="{{ $field }}" value="{{ old($field, $value) }}" maxlength="{{ $max }}" @disabled($field === 'parent_name' && ! $student->parentUser)>
          </div>
        @endforeach
        <div class="col-12"><div class="adm-savebar"><span class="adm-dirty" role="status"></span><button class="ds-btn ds-btn--primary" type="submit">Lưu thay đổi</button></div></div>
      </form>
    </section>
  </div>

  <div class="col-lg-5 d-grid gap-3 align-content-start">
    <section class="adm-card adm-reveal">
      <div class="adm-card-head"><h2>Tài khoản</h2></div>
      <div class="adm-card-body d-grid gap-3">
        @foreach (['Học sinh' => $student->user, 'Phụ huynh' => $student->parentUser] as $label => $account)
          <div class="adm-acc">
            <div>
            <strong>{{ $label }}: {{ $account?->username ?? 'chưa có' }}</strong>
            @if ($account)
              <div class="small text-secondary">{{ $account->is_active ? 'Hoạt động' : 'Đang khóa' }} · {{ $account->last_login_at ? 'đăng nhập gần nhất '.\Illuminate\Support\Carbon::parse($account->last_login_at)->format('H:i d/m/Y') : 'chưa đăng nhập' }}</div>
            @endif
            </div>
            @if ($label === 'Phụ huynh' && $account)
              <form method="POST" action="{{ route('admin.parents.toggle', $student) }}"
                    data-confirm="{{ $account->is_active ? 'Tạm khóa' : 'Mở lại' }} tài khoản {{ $account->username }}?" data-confirm-title="Tài khoản phụ huynh" data-confirm-ok="Đồng ý">
                @csrf
                <button class="ds-btn ds-btn--sm {{ $account->is_active ? 'ds-btn--danger' : 'ds-btn--soft' }}" type="submit">{{ $account->is_active ? 'Tạm khóa' : 'Mở lại' }}</button>
              </form>
            @endif
          </div>
        @endforeach
        <form method="POST" action="{{ route('admin.students.manage.reset', $student) }}" class="d-flex flex-wrap gap-2"
              data-confirm="Cấp lại mật khẩu? Mật khẩu cũ của tài khoản được chọn sẽ không dùng được nữa." data-confirm-title="Cấp lại mật khẩu">
          @csrf <input type="hidden" name="who" value="hs">
          @foreach (['ca-hai' => 'Cấp lại cả hai', 'hs' => 'Chỉ học sinh', 'ph' => 'Chỉ phụ huynh'] as $who => $text)
            <button class="ds-btn ds-btn--sm {{ $who === 'ca-hai' ? 'ds-btn--primary' : 'ds-btn--outline' }}" type="submit" onclick="this.form.elements.who.value='{{ $who }}'">{{ $text }}</button>
          @endforeach
        </form>
      </div>
    </section>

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
@endsection
