@extends('layouts.admin')

@section('title', 'Lớp và phân công')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-classes.css') }}">
<script src="{{ asset('js/admin-classes.js') }}" defer></script>
@endpush

@section('content')
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
    <div>
      <h1>Lớp và phân công</h1>
      <p>{{ $year ? 'Năm học '.$year->name : 'Chưa có năm học hiện tại.' }}</p>
    </div>
  </div>
</div>

@if ($errors->any())
  <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

@if ($year)
  <nav class="cl-grades mb-3" aria-label="Danh sách lớp">
    @foreach ($classes->groupBy('grade_level') as $grade => $group)
      <div class="cl-grade">
        <h2>Khối {{ $grade }}</h2>
        <div class="cl-chips">
          @foreach ($group as $c)
            <a class="adm-cls {{ $class?->id === $c->id ? 'is-active' : '' }}" @if ($class?->id === $c->id) aria-current="page" @endif href="{{ route('admin.classes.index', ['lop' => $c->id]) }}">
              <b>{{ $c->name }}</b>
              <small>{{ $c->size }} học sinh</small>
              <small>{{ $c->homeroomTeacher?->full_name ?? 'Chưa có chủ nhiệm' }}</small>
            </a>
          @endforeach
        </div>
      </div>
    @endforeach
  </nav>

  <details class="adm-card mb-3" @if ($classes->isEmpty()) open @endif>
    <summary class="adm-card-body">Tạo lớp mới</summary>
    <form method="POST" action="{{ route('admin.classes.store') }}" class="adm-card-body adm-tt-filter">
      @csrf
      <div>
        <label class="ds-label" for="name">Tên lớp</label>
        <input class="form-control" id="name" name="name" maxlength="20" required value="{{ old('name') }}" placeholder="10A1">
      </div>
      <div>
        <label class="ds-label" for="grade_level">Khối</label>
        <select class="form-select" id="grade_level" name="grade_level">
          @foreach ([10, 11, 12] as $g) <option value="{{ $g }}">Khối {{ $g }}</option> @endforeach
        </select>
      </div>
      <button class="ds-btn ds-btn--primary" type="submit">Tạo lớp</button>
    </form>
  </details>
@endif

@if ($class)
  <div class="cl-tabs" data-tabs hidden aria-label="Nội dung lớp {{ $class->name }}">
    <button type="button" data-tab="day">Giáo viên dạy môn</button>
    <button type="button" data-tab="lop">Chủ nhiệm, tên lớp</button>
    <button type="button" data-tab="hs">Học sinh ({{ $students->count() }})</button>
  </div>
  <section class="adm-card mb-3" data-panel="lop">
    <div class="adm-card-head"><h2>Tên lớp</h2></div>
    <div class="adm-card-body d-flex flex-wrap gap-2">
      <form method="POST" action="{{ route('admin.classes.rename', $class->id) }}" class="d-flex gap-2">
        @csrf
        <input class="form-control" name="name" value="{{ $class->name }}" maxlength="20" required aria-label="Tên lớp">
        <button class="ds-btn ds-btn--outline" type="submit">Đổi tên</button>
      </form>
      <form method="POST" action="{{ route('admin.classes.destroy', $class->id) }}" data-confirm="Xóa lớp {{ $class->name }}?" data-confirm-title="Xóa lớp" data-confirm-ok="Xóa" data-confirm-danger="1">
        @csrf @method('DELETE')
        <button class="ds-btn ds-btn--danger" type="submit">Xóa lớp</button>
      </form>
    </div>
  </section>
  <section class="adm-card mb-3" data-panel="lop">
    <div class="adm-card-head"><h2>Chủ nhiệm lớp {{ $class->name }}</h2></div>
    <form method="POST" action="{{ route('admin.classes.homeroom', $class->id) }}" class="adm-card-body adm-tt-filter">
      @csrf
      <div>
        <label class="ds-label" for="teacher_id">Giáo viên chủ nhiệm</label>
        <select class="form-select" id="teacher_id" name="teacher_id">
          <option value="">Chưa phân công</option>
          @foreach ($teachers as $t) <option value="{{ $t->id }}" @selected($class->homeroom_teacher_id === $t->id)>{{ $t->full_name }} ({{ $t->teacher_code }})</option> @endforeach
        </select>
      </div>
      <button class="ds-btn ds-btn--primary" type="submit">Lưu chủ nhiệm</button>
    </form>
  </section>

  <section class="adm-card mb-3" data-panel="day">
    <div class="adm-card-head"><h2>Giáo viên dạy môn lớp {{ $class->name }}</h2></div>
    <form method="POST" action="{{ route('admin.classes.assignments', $class->id) }}" class="adm-card-body" data-assign>
      @csrf
      <label class="cl-all" data-all-wrap hidden><input type="checkbox" data-all-teachers> Hiện cả giáo viên môn khác</label>
      <div class="cl-subjects">
        @foreach ($subjects as $s)
          @php
            $mine = $teachers->filter(fn ($t) => in_array($s->id, $taught->get($t->id, [])));
            $fresh = $teachers->reject(fn ($t) => $taught->has($t->id));
            $others = $teachers->diff($mine)->diff($fresh);
          @endphp
          <div class="cl-subject">
            <label class="ds-label" for="s{{ $s->id }}">{{ $s->name }}</label>
            <select class="form-select" id="s{{ $s->id }}" name="teachers[{{ $s->id }}]">
              <option value="">Chưa phân công</option>
              @foreach (['Giáo viên môn này' => $mine, 'Chưa dạy môn nào' => $fresh, 'Giáo viên môn khác' => $others] as $label => $list)
                @if ($list->isNotEmpty())
                  <optgroup label="{{ $label }}" @if ($label === 'Giáo viên môn khác') data-other @endif>
                    @foreach ($list as $t) <option value="{{ $t->id }}" @selected($assigned->get($s->id) === $t->id)>{{ $t->full_name }}</option> @endforeach
                  </optgroup>
                @endif
              @endforeach
            </select>
          </div>
        @endforeach
      </div>
      <div class="cl-save">
        <span data-changed aria-live="polite"></span>
        <button class="ds-btn ds-btn--primary" type="submit">Lưu phân công</button>
      </div>
    </form>
  </section>

  <section class="adm-card" data-panel="hs">
    <div class="adm-card-head"><h2>Học sinh ({{ $students->count() }})</h2></div>
    <form method="POST" action="{{ route('admin.classes.transfer', $class->id) }}" class="adm-card-body" data-transfer data-confirm="Chuyển các học sinh đã chọn sang lớp khác?" data-confirm-title="Chuyển lớp" data-confirm-ok="Chuyển">
      @csrf
      <input type="search" class="form-control mb-2" data-find placeholder="Tìm theo tên hoặc mã" aria-label="Tìm học sinh">
      <label class="adm-cls-row"><input type="checkbox" data-all> Chọn tất cả đang hiện</label>
      <div class="adm-cls-students">
        @foreach ($students as $row)
          <label class="adm-cls-row"><input type="checkbox" name="students[]" value="{{ $row->student_id }}"> <span>{{ $row->student?->full_name }}</span> <small>{{ $row->student?->student_code }}</small></label>
        @endforeach
      </div>
      @if ($targets->isEmpty())
        <p class="adm-muted mt-2 mb-0">Chưa có lớp khác cùng khối để chuyển đến.</p>
      @else
        <div class="adm-tt-filter mt-3">
          <div>
            <label class="ds-label" for="to">Chuyển đến lớp</label>
            <select class="form-select" id="to" name="to">
              @foreach ($targets as $c) <option value="{{ $c->id }}">{{ $c->name }}</option> @endforeach
            </select>
          </div>
          <button class="ds-btn ds-btn--primary" type="submit">Chuyển lớp (<span data-count>0</span>)</button>
        </div>
      @endif
    </form>
  </section>
@endif
@endsection
