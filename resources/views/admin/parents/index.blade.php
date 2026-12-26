@extends('layouts.admin')

@section('title', 'Phụ huynh')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-people.css') }}">
<script src="{{ asset('js/admin-people.js') }}" defer></script>
@endpush

@section('content')
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
    <div>
      <h1>Phụ huynh</h1>
      <p>Mỗi học sinh gắn một tài khoản phụ huynh (mặc định PH + mã học sinh); anh chị em có thể dùng chung. Tạo tài khoản còn thiếu, cấp lại mật khẩu khi quên, tạm khóa khi cần.</p>
    </div>
  </div>
</div>

@include('admin.partials.credentials')

<div class="adm-stats mb-3" style="grid-template-columns:repeat(3,minmax(0,1fr))">
  <div class="adm-stat adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $total }}">{{ $total }}</span><span class="adm-stat-lbl">Học sinh</span></span>
  </div>
  <div class="adm-stat adm-stat--ok adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-check"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $total - $missing }}">{{ $total - $missing }}</span><span class="adm-stat-lbl">Đã có phụ huynh</span></span>
  </div>
  <div class="adm-stat adm-stat--warn adm-reveal">
    <span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#warn"/></svg></span>
    <span><span class="adm-stat-num" data-count="{{ $missing }}">{{ $missing }}</span><span class="adm-stat-lbl">Chưa có phụ huynh</span></span>
  </div>
</div>

<details id="them" class="adm-card adm-add mb-3" @if ($missing > 0 || $errors->any() || $prefill) open @endif>
  <summary class="adm-card-head"><h2>Tạo tài khoản phụ huynh</h2><span class="adm-muted small">Chỉ tạo được cho học sinh chưa có phụ huynh.</span></summary>
  <form class="adm-card-body" method="POST" action="{{ route('admin.parents.store') }}">
    @csrf
    <div class="row g-3 align-items-end">
      <div class="col-md-4">
        <label class="ds-label" for="student_code">Mã học sinh</label>
        <input class="form-control @error('student_code') is-invalid @enderror" id="student_code" name="student_code" value="{{ old('student_code', $prefill) }}" maxlength="30" required autocomplete="off">
      </div>
      <div class="col-md-5">
        <label class="ds-label" for="full_name">Họ tên phụ huynh (không bắt buộc)</label>
        <input class="form-control" id="full_name" name="full_name" value="{{ old('full_name') }}" maxlength="140" placeholder="Bỏ trống thì đặt là &quot;Phụ huynh + tên học sinh&quot;" autocomplete="off">
      </div>
      <div class="col-md-3 d-grid"><button class="ds-btn ds-btn--primary" type="submit">Tạo tài khoản</button></div>
    </div>
  </form>
</details>

<details class="adm-card adm-add mb-3" @if ($errors->has('link_code') || $errors->has('link_parent')) open @endif>
  <summary class="adm-card-head"><h2>Gắn thêm con vào tài khoản đã có</h2><span class="adm-muted small">Dùng khi một phụ huynh có nhiều con trong trường.</span></summary>
  <form class="adm-card-body" method="POST" action="{{ route('admin.parents.link') }}">
    @csrf
    <div class="row g-3 align-items-end">
      <div class="col-md-4"><label class="ds-label" for="link_code">Mã học sinh chưa có phụ huynh</label><input class="form-control" id="link_code" name="link_code" value="{{ old('link_code') }}" maxlength="30" required></div>
      <div class="col-md-5"><label class="ds-label" for="link_parent">Tên đăng nhập phụ huynh</label><input class="form-control" id="link_parent" name="link_parent" value="{{ old('link_parent') }}" maxlength="50" placeholder="Ví dụ PH001" required></div>
      <div class="col-md-3 d-grid"><button class="ds-btn ds-btn--primary" type="submit">Gắn vào tài khoản</button></div>
    </div>
    @foreach (['link_code', 'link_parent'] as $f) @error($f)<p class="text-danger mt-2 mb-0">{{ $message }}</p>@enderror @endforeach
  </form>
</details>

<section class="adm-card adm-reveal">
  <div class="adm-card-head">
    <div class="adm-chips" role="group" aria-label="Lọc học sinh">
      <a class="adm-chip" href="{{ route('admin.parents.index', array_filter(['q' => $q])) }}" @if ($filter === 'tat-ca') aria-current="true" style="background:var(--primary);color:var(--on-primary);border-color:var(--primary)" @endif>Tất cả <small>{{ $total }}</small></a>
      <a class="adm-chip" href="{{ route('admin.parents.index', array_filter(['q' => $q, 'loc' => 'thieu'])) }}" @if ($filter === 'thieu') aria-current="true" style="background:var(--primary);color:var(--on-primary);border-color:var(--primary)" @endif>Chưa có phụ huynh <small>{{ $missing }}</small></a>
    </div>
    <form method="GET" action="{{ route('admin.parents.index') }}" class="adm-search" role="search">
      @if ($filter === 'thieu')<input type="hidden" name="loc" value="thieu">@endif
      <input class="form-control form-control-sm" type="search" name="q" value="{{ $q }}" placeholder="Tìm theo tên hoặc mã học sinh" aria-label="Tìm học sinh">
      <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit">Tìm</button>
    </form>
  </div>

  @if ($students->isEmpty())
    <p class="text-center text-secondary py-5 mb-0">Không có học sinh nào khớp.</p>
  @else
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <caption class="visually-hidden">Học sinh và tài khoản phụ huynh</caption>
        <thead>
          <tr><th scope="col">Mã HS</th><th scope="col">Học sinh</th><th scope="col">Tài khoản phụ huynh</th><th scope="col">Trạng thái</th><th scope="col">Đăng nhập gần nhất</th><th scope="col">Thao tác</th></tr>
        </thead>
        <tbody>
          @foreach ($students as $student)
            @php $parent = $student->parentUser; @endphp
            <tr>
              <td data-label="Mã HS">{{ $student->student_code }}</td>
              <td data-label="Học sinh"><span><strong data-avatar>{{ $student->full_name }}</strong></span></td>
              <td data-label="Tài khoản phụ huynh">{{ $parent?->username ?? '—' }}</td>
              <td data-label="Trạng thái">
                @if ($parent === null)
                  <span class="ds-badge ds-badge--warn">Chưa có</span>
                @elseif ($parent->is_active)
                  <span class="ds-badge ds-badge--ok">Hoạt động</span>
                @else
                  <span class="ds-badge ds-badge--bad">Tạm khóa</span>
                @endif
              </td>
              <td data-label="Đăng nhập gần nhất">{{ $parent?->last_login_at?->format('H:i d/m/Y') ?? ($parent ? 'Chưa đăng nhập' : '—') }}</td>
              <td data-label="Thao tác">
                @if ($parent === null)
                  <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('admin.parents.index', ['ma' => $student->student_code]) }}#them">Tạo tài khoản</a>
                @else
                  <div class="adm-rowact">
                    @if (isset($shared[$parent->id]))
                      <form method="POST" action="{{ route('admin.parents.unlink', $student) }}" data-confirm="Gỡ {{ $student->full_name }} khỏi tài khoản {{ $parent->username }}?" data-confirm-title="Gỡ liên kết" data-confirm-ok="Gỡ">
                        @csrf
                        <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit">Gỡ liên kết</button>
                      </form>
                    @endif
                    <form method="POST" action="{{ route('admin.parents.reset', $student) }}"
                          data-confirm="Cấp mật khẩu mới cho {{ $parent->username }}? Mật khẩu cũ mất hiệu lực và tài khoản bị đăng xuất khỏi mọi thiết bị."
                          data-confirm-title="Cấp lại mật khẩu" data-confirm-ok="Cấp lại">
                      @csrf
                      <button class="ds-btn ds-btn--outline ds-btn--sm" type="submit" aria-label="Cấp lại mật khẩu cho {{ $parent->username }}">Cấp lại mật khẩu</button>
                    </form>
                    <form method="POST" action="{{ route('admin.parents.toggle', $student) }}"
                          data-confirm="{{ $parent->is_active ? 'Tạm khóa tài khoản '.$parent->username.'? Phụ huynh sẽ không đăng nhập được cho tới khi mở lại.' : 'Mở lại tài khoản '.$parent->username.'?' }}"
                          data-confirm-title="{{ $parent->is_active ? 'Tạm khóa tài khoản' : 'Mở lại tài khoản' }}" data-confirm-ok="{{ $parent->is_active ? 'Tạm khóa' : 'Mở lại' }}" @if ($parent->is_active) data-confirm-danger="1" @endif>
                      @csrf
                      <button class="ds-btn {{ $parent->is_active ? 'ds-btn--danger' : 'ds-btn--soft' }} ds-btn--sm" type="submit" aria-label="{{ $parent->is_active ? 'Tạm khóa' : 'Mở lại' }} tài khoản {{ $parent->username }}">{{ $parent->is_active ? 'Tạm khóa' : 'Mở lại' }}</button>
                    </form>
                  </div>
                @endif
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
