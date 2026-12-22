@extends('layouts.admin')

@section('title', 'Giáo viên')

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
  <div class="adm-banner-actions"><a class="ds-btn ds-btn--soft" href="#them">Thêm giáo viên</a></div>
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

<section id="them" class="adm-card mb-3 adm-reveal">
  <div class="adm-card-head"><h2>Thêm giáo viên</h2><span class="adm-muted small">Để trống dòng không dùng. Tối đa 100 dòng.</span></div>
  <form class="adm-card-body d-grid gap-3" method="POST" action="{{ route('admin.teachers.store') }}">
    @csrf
    <div class="adm-formrows" data-rows-host data-next="{{ $nextIndex }}">
      <div class="adm-formrow adm-formrow--head" aria-hidden="true"><span>#</span><span>Mã giáo viên</span><span>Họ tên</span><span>Số điện thoại</span><span></span></div>
      @foreach ($rows as $i => $row)
        <div class="adm-formrow" data-row>
          <span class="adm-formrow-n" aria-hidden="true">{{ $i + 1 }}</span>
          <input class="form-control @error("teachers.$i.teacher_code") is-invalid @enderror" name="teachers[{{ $i }}][teacher_code]" value="{{ $row['teacher_code'] ?? '' }}" maxlength="30" placeholder="VD: 0123" aria-label="Mã giáo viên dòng {{ $i + 1 }}" autocomplete="off">
          <input class="form-control" name="teachers[{{ $i }}][full_name]" value="{{ $row['full_name'] ?? '' }}" maxlength="150" placeholder="Nguyễn Văn A" aria-label="Họ tên dòng {{ $i + 1 }}" autocomplete="off">
          <input class="form-control" name="teachers[{{ $i }}][phone]" value="{{ $row['phone'] ?? '' }}" maxlength="20" inputmode="tel" placeholder="Không bắt buộc" aria-label="Số điện thoại dòng {{ $i + 1 }}" autocomplete="off">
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
        <button type="button" class="adm-copy" data-remove-row aria-label="Xóa dòng __N__">×</button>
      </div>
    </template>

    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="ds-btn ds-btn--soft" data-add-row>+ Thêm dòng</button>
      <button class="ds-btn ds-btn--primary" type="submit">Tạo tài khoản giáo viên</button>
    </div>
  </form>
</section>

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
            <th scope="col">Mã</th><th scope="col">Họ tên</th><th scope="col">Tên đăng nhập</th>
            <th scope="col">Điện thoại</th><th scope="col">Phân công</th><th scope="col">Trạng thái</th><th scope="col">Đăng nhập gần nhất</th><th scope="col">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($teachers as $teacher)
            @php $user = $teacher->user; @endphp
            <tr>
              <td data-label="Mã">{{ $teacher->teacher_code }}</td>
              <td data-label="Họ tên"><strong>{{ $teacher->full_name }}</strong></td>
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
              <td data-label="Thao tác">
                <details class="mb-2">
                  <summary class="ds-btn ds-btn--soft ds-btn--sm">Sửa</summary>
                  <form method="POST" action="{{ route('admin.teachers.update', $teacher) }}" class="d-grid gap-2 mt-2">
                    @csrf
                    <input class="form-control form-control-sm" name="full_name" value="{{ $teacher->full_name }}" maxlength="150" required aria-label="Họ tên">
                    <input class="form-control form-control-sm" name="phone" value="{{ $teacher->phone }}" maxlength="20" inputmode="tel" placeholder="Điện thoại" aria-label="Điện thoại">
                    <button class="ds-btn ds-btn--primary ds-btn--sm" type="submit">Lưu</button>
                  </form>
                </details>
                @if ($user !== null)
                  <div class="adm-rowact">
                    <form method="POST" action="{{ route('admin.teachers.reset', $teacher) }}"
                          data-confirm="Cấp mật khẩu mới cho {{ $teacher->full_name }}? Mật khẩu cũ mất hiệu lực và tài khoản bị đăng xuất khỏi mọi thiết bị."
                          data-confirm-title="Cấp lại mật khẩu" data-confirm-ok="Cấp lại">
                      @csrf
                      <button class="ds-btn ds-btn--outline ds-btn--sm" type="submit" aria-label="Cấp lại mật khẩu cho {{ $teacher->full_name }}">Cấp lại mật khẩu</button>
                    </form>
                    <form method="POST" action="{{ route('admin.teachers.toggle', $teacher) }}"
                          data-confirm="{{ $user->is_active ? 'Tạm khóa tài khoản của '.$teacher->full_name.'? Giáo viên sẽ không đăng nhập được cho tới khi mở lại.' : 'Mở lại tài khoản của '.$teacher->full_name.'?' }}"
                          data-confirm-title="{{ $user->is_active ? 'Tạm khóa tài khoản' : 'Mở lại tài khoản' }}" data-confirm-ok="{{ $user->is_active ? 'Tạm khóa' : 'Mở lại' }}" @if ($user->is_active) data-confirm-danger="1" @endif>
                      @csrf
                      <button class="ds-btn {{ $user->is_active ? 'ds-btn--danger' : 'ds-btn--soft' }} ds-btn--sm" type="submit" aria-label="{{ $user->is_active ? 'Tạm khóa' : 'Mở lại' }} tài khoản {{ $teacher->full_name }}">{{ $user->is_active ? 'Tạm khóa' : 'Mở lại' }}</button>
                    </form>
                  </div>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="adm-card-body pt-2">{{ $teachers->links('pagination::bootstrap-5') }}</div>
  @endif
</section>
@endsection
