@extends('layouts.admin')

@section('title', 'Nhập giáo viên')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-import.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin-people.css') }}">
<script src="{{ asset('js/admin-people.js') }}" defer></script>
@endpush

@section('content')
<div class="adm-imp">
@php
    $done = ! empty(session('credentials'));
    $step = $done ? 3 : ($rows ? 2 : 1);
    $bad = $rows ? count(array_filter($rows, fn ($r) => $r['errors'] !== [])) : 0;
@endphp

<ol class="tch-steps adm-steps" aria-label="Các bước nhập danh sách">
  @foreach ([1 => 'Tải tệp lên', 2 => 'Kiểm tra tệp', 3 => 'Nhận mật khẩu'] as $number => $label)
    <li class="tch-step @if ($step === $number) is-current @elseif ($step > $number) is-done @endif" data-step="{{ $number }}">
      <span class="tch-step-num" aria-hidden="true">{{ $number }}</span><span>{{ $label }}</span>
    </li>
  @endforeach
</ol>

<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>
    <div>
      <h1>Nhập danh sách giáo viên</h1>
      <p>Tải mẫu Excel, điền giáo viên rồi tải lên. Hệ thống kiểm tra từng dòng và cho xem trước rồi mới ghi.</p>
    </div>
  </div>
  <div class="adm-banner-actions"><a class="ds-btn ds-btn--soft" href="{{ route('admin.teacher-import.template') }}">Tải mẫu Excel</a></div>
</div>

@include('admin.partials.credentials')

@if (! $rows)
  <div class="row g-3 mb-3">
    <div class="col-lg-7">
      <form class="adm-card h-100 adm-reveal" method="POST" action="{{ route('admin.teacher-import.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="adm-card-body d-grid gap-3">
          <label class="adm-drop" for="file">
            <span class="adm-drop-ico" aria-hidden="true"><svg class="i"><use href="#a-upload"/></svg></span>
            <strong>Tệp Excel hoặc CSV</strong>
            <span class="adm-drop-hint adm-muted">Kéo thả tệp vào đây hoặc bấm để chọn (.xlsx, .csv)</span>
            <span class="adm-file-name"></span>
            <input type="file" id="file" name="file" accept=".xlsx,.csv" required>
          </label>
          <button class="ds-btn ds-btn--primary" type="submit">Tải lên và kiểm tra</button>
        </div>
      </form>
    </div>
    <div class="col-lg-5">
      <section class="adm-card h-100 adm-reveal">
        <div class="adm-card-head"><h2><svg class="i" aria-hidden="true"><use href="#a-file"/></svg>Định dạng tệp</h2></div>
        <div class="adm-card-body d-grid gap-3">
          <ul class="adm-cols">
            <li class="is-req">Mã giáo viên</li><li class="is-req">Họ tên</li><li class="is-req">Môn học</li>
            <li>Ngày sinh</li><li>Giới tính</li><li>Số điện thoại</li><li>Địa chỉ</li>
          </ul>
          <p class="text-secondary small mb-0">Môn học ghi đúng tên hoặc mã môn của trường. Ngày sinh dạng ngày/tháng/năm. Tối đa 100 giáo viên mỗi tệp; tên đăng nhập là GV + mã.</p>
        </div>
      </section>
    </div>
  </div>
@else
  <section class="adm-card mb-3 imp-sum">
    <div class="imp-verdict {{ $bad ? 'is-bad' : 'is-ok' }}">
      <h2>Kết quả kiểm tra</h2>
      <p>{{ $bad ? 'Hãy sửa các dòng lỗi trong tệp rồi tải lên lại.' : 'Tệp hợp lệ. Bấm xác nhận để tạo tài khoản.' }}</p>
      <div class="imp-meter" aria-hidden="true"><i style="width:{{ round((count($rows) - $bad) * 100 / count($rows)) }}%"></i></div>
      <div class="d-flex flex-wrap gap-2">
        <span class="ds-badge">Tổng số dòng: {{ count($rows) }}</span>
        <span class="ds-badge ds-badge--ok">Hợp lệ: {{ count($rows) - $bad }}</span>
        <span class="ds-badge {{ $bad ? 'ds-badge--bad' : '' }}">Có lỗi: {{ $bad }}</span>
      </div>
    </div>
    <div class="imp-actions">
      <a class="ds-btn ds-btn--outline" href="{{ route('admin.teacher-import.create') }}">← Quay lại</a>
      @unless ($bad)
        <form method="POST" action="{{ route('admin.teacher-import.confirm') }}"
              data-confirm="Hệ thống sẽ tạo {{ count($rows) }} tài khoản giáo viên." data-confirm-title="Xác nhận nhập danh sách" data-confirm-ok="Nhập {{ count($rows) }} giáo viên">
          @csrf
          <button class="ds-btn ds-btn--primary" type="submit">Xác nhận nhập {{ count($rows) }} giáo viên</button>
        </form>
      @endunless
    </div>
  </section>

  <section class="adm-card imp-rows">
    <div class="adm-card-head"><h2>Từng dòng của tệp</h2></div>
    <ol class="imp-list">
      @foreach ($rows as $row)
        <li @class(['imp-item', 'is-bad' => $row['errors'] !== []])>
          <div class="imp-who">
            <span class="imp-line">Dòng {{ $row['line'] }}</span>
            <strong>{{ $row['full_name'] ?: '(chưa có tên)' }}</strong>
            <span class="adm-muted">{{ $row['teacher_code'] }}</span>
            <span class="ds-badge {{ $row['errors'] === [] ? 'ds-badge--ok' : 'ds-badge--bad' }}">{{ $row['errors'] === [] ? 'Hợp lệ' : count($row['errors']).' lỗi' }}</span>
          </div>
          <dl class="imp-meta">
            @foreach (['Môn học' => $row['subject'], 'Ngày sinh' => $row['date_of_birth'] ? \Illuminate\Support\Carbon::parse($row['date_of_birth'])->format('d/m/Y') : '', 'Giới tính' => $row['gender'], 'Điện thoại' => $row['phone'], 'Địa chỉ' => $row['address']] as $label => $value)
              @if (filled($value))<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
            @endforeach
          </dl>
          @if ($row['errors'] !== [])
            <ul class="adm-errs">@foreach ($row['errors'] as $message)<li>{{ $message }}</li>@endforeach</ul>
          @endif
        </li>
      @endforeach
    </ol>
  </section>
@endif
</div>
@endsection
