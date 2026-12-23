@extends('layouts.admin')

@section('title', 'Môn học, tiết, phòng')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-catalog.css') }}">
<script src="{{ asset('js/admin-catalog.js') }}" defer></script>
@endpush

@section('content')
@php
    $types = \App\Enums\SubjectType::cases();
    $fmt = fn ($t) => substr((string) $t, 0, 5);
@endphp

<div class="cat">
<div class="ds-banner adm-banner cat-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-grid"/></svg></span>
    <div>
      <h1>Môn học, tiết, phòng</h1>
      <p>Thiết lập một lần trước khi xếp thời khóa biểu và nhập điểm: môn học (kèm số tiết cả năm từng khối), giờ các tiết trong ngày và phòng học.</p>
    </div>
  </div>
  <div class="adm-banner-actions">
    <form method="POST" action="{{ route('admin.catalog.preset') }}"
          data-confirm="Thêm các môn THPT chuẩn, 10 tiết trong ngày và 5 tổ hợp xét tuyển (A00, A01, B00, C00, D01) còn thiếu? Những mục đã có được giữ nguyên."
          data-confirm-title="Nạp bộ mẫu THPT" data-confirm-ok="Nạp bộ mẫu">
      @csrf
      <button class="ds-btn ds-btn--soft" type="submit">Nạp bộ mẫu THPT</button>
    </form>
  </div>
</div>

<nav class="cat-tabs mb-3" aria-label="Danh mục">
  <a class="adm-stat" href="#mon"><span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-file"/></svg></span><span><span class="adm-stat-num">{{ $subjects->count() }}</span><span class="adm-stat-lbl">Môn học</span></span></a>
  <a class="adm-stat" href="#tiet"><span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-clock"/></svg></span><span><span class="adm-stat-num">{{ $periods->count() }}</span><span class="adm-stat-lbl">Tiết trong ngày</span></span></a>
  <a class="adm-stat" href="#phong"><span class="adm-stat-ico" aria-hidden="true"><svg class="i"><use href="#a-home"/></svg></span><span><span class="adm-stat-num">{{ $rooms->count() }}</span><span class="adm-stat-lbl">Phòng học</span></span></a>
</nav>

{{-- ============ MÔN HỌC ============ --}}
<section id="mon" class="adm-card cat-panel mb-3">
  <div class="adm-card-head"><h2>Môn học <span class="ds-badge">{{ $subjects->count() }}</span></h2><span class="adm-muted small">Để trống số tiết ở khối nào thì môn không học ở khối đó.</span></div>

  <div class="cat-tools">
    <input type="search" class="form-control" data-search placeholder="Tìm môn theo tên hoặc mã" aria-label="Tìm môn">
    <a class="ds-btn ds-btn--primary ds-btn--sm" href="#mon-moi" data-focus>Thêm môn mới</a>
  </div>

  <div class="adm-cat">
    <div class="adm-cat-row adm-cat-row--head adm-cat-row--subject" aria-hidden="true">
      <span>Mã</span><span>Tên môn</span><span>Loại</span><span>Tự chọn</span><span>Tiết khối 10</span><span>Tiết khối 11</span><span>Tiết khối 12</span><span></span>
    </div>

    @foreach ($subjects as $s)
      @php $lv = $s->levels->pluck('periods_per_year', 'grade_level'); @endphp
      <form id="s-u-{{ $s->id }}" method="POST" action="{{ route('admin.catalog.subjects.update', $s) }}">@csrf</form>
      <form id="s-d-{{ $s->id }}" method="POST" action="{{ route('admin.catalog.subjects.destroy', $s) }}"
            data-confirm="Xóa môn {{ $s->name }}? Chỉ xóa được khi môn chưa được phân công, xếp tiết hay có điểm."
            data-confirm-title="Xóa môn học" data-confirm-ok="Xóa" data-confirm-danger="1">@csrf</form>
      <div class="adm-cat-row adm-cat-row--subject">
        <strong class="adm-cat-code" title="Mã môn không đổi được">{{ $s->code }}</strong>
        <input class="form-control" form="s-u-{{ $s->id }}" name="name" value="{{ $s->name }}" maxlength="100" required aria-label="Tên môn {{ $s->code }}">
        <select class="form-select" form="s-u-{{ $s->id }}" name="type" aria-label="Loại môn {{ $s->code }}">
          @foreach ($types as $t)<option value="{{ $t->value }}" @selected($s->type === $t)>{{ $t->label() }}</option>@endforeach
        </select>
        <label class="adm-cat-check"><input type="checkbox" form="s-u-{{ $s->id }}" name="is_elective" value="1" @checked($s->is_elective)> <span>Tự chọn</span></label>
        @foreach ([10, 11, 12] as $g)
          <input class="form-control" form="s-u-{{ $s->id }}" type="number" name="levels[{{ $g }}]" value="{{ $lv[$g] ?? '' }}" min="1" max="300" inputmode="numeric" placeholder="K{{ $g }}" title="Số tiết cả năm khối {{ $g }}" aria-label="Số tiết cả năm khối {{ $g }} môn {{ $s->code }}">
        @endforeach
        <span class="adm-cat-act">
          <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit" form="s-u-{{ $s->id }}">Lưu</button>
          <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" form="s-d-{{ $s->id }}" aria-label="Xóa môn {{ $s->name }}">Xóa</button>
        </span>
      </div>
    @endforeach

    <p class="cat-empty" data-empty hidden>Không tìm thấy môn nào khớp.</p>

    <form method="POST" action="{{ route('admin.catalog.subjects.store') }}" class="adm-cat-row adm-cat-row--subject adm-cat-row--new" id="mon-moi">
      @csrf
      <input class="form-control @error('code') is-invalid @enderror" name="code" value="{{ old('code') }}" maxlength="20" placeholder="Mã (VD: TOAN)" aria-label="Mã môn mới" required>
      <input class="form-control" name="name" value="{{ old('name') }}" maxlength="100" placeholder="Tên môn mới" aria-label="Tên môn mới" required>
      <select class="form-select" name="type" aria-label="Loại môn mới">
        @foreach ($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
      </select>
      <label class="adm-cat-check"><input type="checkbox" name="is_elective" value="1"> <span>Tự chọn</span></label>
      @foreach ([10, 11, 12] as $g)
        <input class="form-control" type="number" name="levels[{{ $g }}]" min="1" max="300" inputmode="numeric" placeholder="K{{ $g }}" title="Số tiết cả năm khối {{ $g }}" aria-label="Số tiết cả năm khối {{ $g }} môn mới">
      @endforeach
      <span class="adm-cat-act"><button class="ds-btn ds-btn--primary ds-btn--sm" type="submit">Thêm môn</button></span>
    </form>
  </div>
</section>

{{-- ============ TIẾT HỌC ============ --}}
<section id="tiet" class="adm-card cat-panel mb-3">
  <div class="adm-card-head"><h2>Tiết học trong ngày <span class="ds-badge">{{ $periods->count() }}</span></h2><span class="adm-muted small">Giờ bắt đầu và kết thúc từng tiết, dùng cho mọi lớp.</span></div>
  <div class="adm-cat">
    <div class="cat-sessions">
    @foreach ($periods->groupBy(fn ($p) => $fmt($p->start_time) < '12:00' ? 'Buổi sáng' : 'Buổi chiều') as $session => $list)
    <div class="cat-session">
    <h3>{{ $session }} <span>{{ $list->count() }} tiết</span></h3>
    <div class="adm-cat-row adm-cat-row--period cat-period-head" aria-hidden="true"><span>Tiết</span><span>Bắt đầu</span><span>Kết thúc</span><span></span></div>
    @foreach ($list as $p)
      <form id="p-u-{{ $p->id }}" method="POST" action="{{ route('admin.catalog.periods.update', $p) }}">@csrf</form>
      <form id="p-d-{{ $p->id }}" method="POST" action="{{ route('admin.catalog.periods.destroy', $p) }}"
            data-confirm="Xóa tiết {{ $p->number }}? Chỉ xóa được khi tiết chưa có trong thời khóa biểu hay điểm danh."
            data-confirm-title="Xóa tiết học" data-confirm-ok="Xóa" data-confirm-danger="1">@csrf</form>
      <div class="adm-cat-row adm-cat-row--period">
        <label class="adm-cat-lbl">Tiết <input class="form-control" form="p-u-{{ $p->id }}" type="number" name="number" value="{{ $p->number }}" min="1" max="15" required aria-label="Số tiết"></label>
        <label class="adm-cat-lbl">Bắt đầu <input class="form-control" form="p-u-{{ $p->id }}" type="time" name="start_time" value="{{ $fmt($p->start_time) }}" required aria-label="Giờ bắt đầu tiết {{ $p->number }}"></label>
        <label class="adm-cat-lbl">Kết thúc <input class="form-control" form="p-u-{{ $p->id }}" type="time" name="end_time" value="{{ $fmt($p->end_time) }}" required aria-label="Giờ kết thúc tiết {{ $p->number }}"></label>
        <span class="adm-cat-act">
          <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit" form="p-u-{{ $p->id }}">Lưu</button>
          <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" form="p-d-{{ $p->id }}" aria-label="Xóa tiết {{ $p->number }}">Xóa</button>
        </span>
        <small class="cat-duration" data-duration></small>
      </div>
    @endforeach
    </div>
    @endforeach
    </div>
    <h3 class="cat-add-title">Thêm tiết mới</h3>
    <form method="POST" action="{{ route('admin.catalog.periods.store') }}" class="adm-cat-row adm-cat-row--period adm-cat-row--new">
      @csrf
      <label class="adm-cat-lbl">Tiết <input class="form-control" type="number" name="number" value="{{ old('number', ($periods->max('number') ?? 0) + 1) }}" min="1" max="15" required aria-label="Số tiết mới"></label>
      <label class="adm-cat-lbl">Bắt đầu <input class="form-control" type="time" name="start_time" required aria-label="Giờ bắt đầu tiết mới"></label>
      <label class="adm-cat-lbl">Kết thúc <input class="form-control" type="time" name="end_time" required aria-label="Giờ kết thúc tiết mới"></label>
      <span class="adm-cat-act"><button class="ds-btn ds-btn--primary ds-btn--sm" type="submit">Thêm tiết</button></span>
    </form>
  </div>
</section>

{{-- ============ PHÒNG HỌC ============ --}}
<section id="phong" class="adm-card cat-panel">
  <div class="adm-card-head"><h2>Phòng học <span class="ds-badge">{{ $rooms->count() }}</span></h2><span class="adm-muted small">Xóa phòng thì các tiết đã xếp ở phòng đó chuyển về "chưa xếp phòng".</span></div>
  <div class="cat-tools"><input type="search" class="form-control" data-search placeholder="Tìm phòng" aria-label="Tìm phòng"></div>
  <div class="adm-cat">
    <div class="cat-rooms">
    @foreach ($rooms as $r)
      <form id="r-u-{{ $r->id }}" method="POST" action="{{ route('admin.catalog.rooms.update', $r) }}">@csrf</form>
      <form id="r-d-{{ $r->id }}" method="POST" action="{{ route('admin.catalog.rooms.destroy', $r) }}"
            data-confirm="Xóa phòng {{ $r->name }}? Các tiết đã xếp ở phòng này sẽ thành chưa xếp phòng."
            data-confirm-title="Xóa phòng học" data-confirm-ok="Xóa" data-confirm-danger="1">@csrf</form>
      <div class="adm-cat-row adm-cat-row--room">
        <input class="form-control" form="r-u-{{ $r->id }}" name="name" value="{{ $r->name }}" maxlength="50" required aria-label="Tên phòng">
        <input class="form-control" form="r-u-{{ $r->id }}" type="number" name="capacity" value="{{ $r->capacity }}" min="1" max="500" inputmode="numeric" placeholder="Sức chứa" aria-label="Sức chứa phòng {{ $r->name }}">
        <span class="adm-cat-act">
          <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit" form="r-u-{{ $r->id }}">Lưu</button>
          <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" form="r-d-{{ $r->id }}" aria-label="Xóa phòng {{ $r->name }}">Xóa</button>
        </span>
      </div>
    @endforeach
    </div>
    <p class="cat-empty" data-empty hidden>Không tìm thấy phòng nào khớp.</p>
    <h3 class="cat-add-title">Thêm phòng mới</h3>
    <form method="POST" action="{{ route('admin.catalog.rooms.store') }}" class="adm-cat-row adm-cat-row--room adm-cat-row--new">
      @csrf
      <input class="form-control" name="name" maxlength="50" placeholder="Tên phòng mới (VD: A101)" aria-label="Tên phòng mới" required>
      <input class="form-control" type="number" name="capacity" min="1" max="500" inputmode="numeric" placeholder="Sức chứa" aria-label="Sức chứa phòng mới">
      <span class="adm-cat-act"><button class="ds-btn ds-btn--primary ds-btn--sm" type="submit">Thêm phòng</button></span>
    </form>
  </div>
</section>
</div>
@endsection
