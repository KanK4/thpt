@extends('layouts.admin')

@section('title', 'Nhập danh sách học sinh')

@push('head')
<link rel="stylesheet" href="{{ asset('css/admin-import.css') }}">
@endpush

@section('content')
<div class="adm-imp">
@php
    $step = ($result ?? null) ? 3 : (($report ?? null) ? 2 : 1);
    $steps = [1 => 'Tải tệp lên', 2 => 'Kiểm tra tệp', 3 => 'Nhận mật khẩu'];
@endphp

<ol class="tch-steps adm-steps" aria-label="Các bước nhập danh sách">
  @foreach ($steps as $number => $label)
    <li class="tch-step @if ($step === $number) is-current @elseif ($step > $number) is-done @endif" data-step="{{ $number }}" @if ($step === $number) aria-current="step" @endif>
      <span class="tch-step-num" aria-hidden="true">{{ $number }}</span>
      <span>{{ $label }}</span>
      @if ($step > $number)
        <span class="visually-hidden">(đã xong)</span>
      @endif
    </li>
  @endforeach
</ol>

@if ($result ?? null)
  <div class="ds-banner adm-banner mb-3">
    <div class="adm-banner-main">
      <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-check"/></svg></span>
      <div>
        <h1>Đã nhập {{ count($result) }} học sinh</h1>
        <p>Tài khoản học sinh và phụ huynh đã được tạo, mỗi tài khoản có mật khẩu ngẫu nhiên.</p>
      </div>
    </div>
    <div class="adm-banner-actions">
      <a class="ds-btn ds-btn--soft" href="{{ route('admin.students.import.download') }}">Tải CSV tài khoản và mật khẩu</a>
    </div>
  </div>

  <div class="ds-alert ds-alert--warn mb-3" role="note">
    <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
    <div>
      <b>Lưu ý</b>
      <p>
        <strong>Mật khẩu chỉ hiện một lần ở trang này.</strong> Hãy tải tệp CSV về và gửi cho học sinh, phụ huynh.
        Sau khi tải hoặc rời trang, hệ thống không còn lưu mật khẩu dạng chữ.
      </p>
    </div>
  </div>

  <section class="adm-card adm-reveal">
    <div class="adm-card-head">
      <h2>Tài khoản vừa tạo <span class="ds-badge">{{ count($result) }} học sinh</span></h2>
      <button type="button" class="ds-btn ds-btn--soft ds-btn--sm" data-pw-toggle aria-pressed="false" hidden>Ẩn mật khẩu</button>
    </div>
    <ul class="imp-acc">
      @foreach ($result as $item)
        <li class="imp-item">
          <div class="imp-who">
            <strong>{{ $item['full_name'] }}</strong>
            <span class="adm-muted">{{ $item['student_code'] }}, lớp {{ $item['class_name'] }}</span>
          </div>
          @foreach (['student' => 'Học sinh', 'parent' => 'Phụ huynh'] as $key => $role)
            <dl class="imp-login">
              <dt>{{ $role }}</dt>
              <dd>{{ $item[$key.'_username'] }}</dd>
              <dd><span class="adm-pw"><code>{{ $item[$key.'_password'] }}</code><button type="button" class="adm-copy" data-copy="{{ $item[$key.'_password'] }}" aria-label="Sao chép mật khẩu {{ mb_strtolower($role) }} của {{ $item['full_name'] }}">⧉</button></span></dd>
            </dl>
          @endforeach
        </li>
      @endforeach
    </ul>
  </section>
@else
  @unless ($report ?? null)
  <div class="ds-banner adm-banner mb-3">
    <div class="adm-banner-main">
      <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-users"/></svg></span>
      <div>
        <h1>Nhập danh sách học sinh</h1>
        <p>Tải mẫu Excel về, điền học sinh vào rồi tải lên. Hệ thống kiểm tra từng dòng và cho xem trước rồi mới ghi.</p>
      </div>
    </div>
    <div class="adm-banner-actions">
      <a class="ds-btn ds-btn--soft" href="{{ route('admin.students.import.template.xlsx') }}">Tải mẫu Excel</a>
      <a class="ds-btn ds-btn--soft" href="{{ route('admin.students.import.template') }}">Tải mẫu CSV</a>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-lg-7">
      <form class="adm-card h-100 adm-reveal" method="POST" action="{{ route('admin.students.import.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="adm-card-body d-grid gap-3">
          <label class="adm-drop" for="file">
            <span class="adm-drop-ico" aria-hidden="true"><svg class="i"><use href="#a-upload"/></svg></span>
            <strong>Tệp Excel hoặc CSV</strong>
            <span class="adm-drop-hint adm-muted">Kéo thả tệp vào đây hoặc bấm để chọn (.xlsx, .csv, .txt)</span>
            <span class="adm-file-name"></span>
            <input type="file" id="file" name="file" accept=".xlsx,.csv,.txt" required>
          </label>
          <button class="ds-btn ds-btn--primary" type="submit">Tải lên và kiểm tra</button>
        </div>
      </form>
    </div>

    <div class="col-lg-5">
      <section class="adm-card h-100 adm-reveal">
        <div class="adm-card-head"><h2><svg class="i" aria-hidden="true"><use href="#a-file"/></svg>Định dạng tệp</h2></div>
        <div class="adm-card-body d-grid gap-3">
          <div>
            <p class="adm-muted small mb-2">Cột bắt buộc (UTF-8):</p>
            <ul class="adm-cols">
              <li class="is-req">ma_hoc_sinh</li><li class="is-req">ho_ten</li><li class="is-req">ngay_sinh</li><li class="is-req">lop</li>
            </ul>
            <p class="adm-muted small mt-2 mb-2">Cột tùy chọn:</p>
            <ul class="adm-cols"><li>gioi_tinh</li><li>so_dien_thoai</li><li>phu_huynh</li><li>sdt_phu_huynh</li><li>dia_chi</li></ul>
          </div>
          <p class="text-secondary small mb-0">
            Ngày sinh theo dd/mm/yyyy hoặc yyyy-mm-dd; giới tính ghi Nam hoặc Nữ. Chỉ tạo học sinh mới, xếp vào lớp của năm học hiện tại.
          </p>
          <p class="text-secondary small mb-0">
            Mỗi học sinh được tạo kèm tài khoản học sinh (HS + mã) và tài khoản phụ huynh (PH + mã) với mật khẩu ngẫu nhiên.
          </p>
        </div>
      </section>
    </div>
  </div>

  @endunless

  @if ($report ?? null)
    <section class="adm-card mb-3 imp-sum">
      @php $total = $report->total(); $pct = $total ? round($report->validCount() * 100 / $total) : 0; @endphp
      <div class="imp-verdict {{ $report->isValid() ? 'is-ok' : 'is-bad' }}">
        <h2>Kết quả kiểm tra</h2>
        @if ($report->isValid())
          <p>Tệp hợp lệ. Bấm xác nhận để ghi {{ $total }} học sinh vào hệ thống (tất cả hoặc không gì cả).</p>
        @elseif ($total === 0)
          <p>Tệp không có dòng dữ liệu nào.</p>
        @else
          <p>Hãy sửa các dòng lỗi trong tệp rồi tải lên lại.</p>
        @endif
        <div class="imp-meter" aria-hidden="true"><i style="width:{{ $pct }}%"></i></div>
        <div class="d-flex flex-wrap gap-2">
          <span class="ds-badge">Tổng số dòng: {{ $total }}</span>
          <span class="ds-badge ds-badge--ok">Hợp lệ: {{ $report->validCount() }}</span>
          <span class="ds-badge {{ $report->invalidCount() > 0 ? 'ds-badge--bad' : '' }}">Có lỗi: {{ $report->invalidCount() }}</span>
        </div>
      </div>
      <div class="imp-actions">
        <a class="ds-btn ds-btn--outline" href="{{ url('quan-tri/hoc-sinh/nhap-danh-sach') }}">← Quay lại</a>
        @if ($report->isValid())
          <form method="POST" action="{{ route('admin.students.import.confirm') }}"
                data-confirm="Hệ thống sẽ tạo {{ $report->total() }} học sinh cùng tài khoản học sinh và phụ huynh. Việc này ghi vào dữ liệu thật của trường."
                data-confirm-title="Xác nhận nhập danh sách" data-confirm-ok="Nhập {{ $report->total() }} học sinh">
            @csrf
            <button class="ds-btn ds-btn--primary" type="submit">Xác nhận nhập {{ $report->total() }} học sinh</button>
          </form>
        @endif
      </div>
    </section>

    <section class="adm-card imp-rows">
      <div class="adm-card-head">
        <h2>Từng dòng của tệp</h2>
        @if ($report->invalidCount() > 0)
          <div class="adm-chips" role="group" aria-label="Lọc dòng theo kết quả" data-filter-group="import-rows">
            <button type="button" class="adm-chip" data-filter="all" aria-pressed="true">Tất cả <small>{{ $report->total() }}</small></button>
            <button type="button" class="adm-chip" data-filter="bad" aria-pressed="false">Dòng lỗi <small>{{ $report->invalidCount() }}</small></button>
            <button type="button" class="adm-chip" data-filter="ok" aria-pressed="false">Dòng tốt <small>{{ $report->validCount() }}</small></button>
          </div>
        @endif
      </div>
      <div id="import-rows">
        <ol class="imp-list">
          @foreach ($report->rows as $row)
            @php $rowErrors = $report->errorsFor($row->line); @endphp
            <li data-state="{{ $rowErrors === [] ? 'ok' : 'bad' }}" @class(['imp-item', 'is-bad' => $rowErrors !== []])>
              <div class="imp-who">
                <span class="imp-line">Dòng {{ $row->line }}</span>
                <strong>{{ $row->fullName ?: '(chưa có tên)' }}</strong>
                <span class="adm-muted">{{ $row->studentCode }}@if ($row->className), lớp {{ $row->className }}@endif</span>
                <span class="ds-badge {{ $rowErrors === [] ? 'ds-badge--ok' : 'ds-badge--bad' }}">{{ $rowErrors === [] ? 'Hợp lệ' : count($rowErrors).' lỗi' }}</span>
              </div>
              <dl class="imp-meta">
                @foreach ([
                  'Ngày sinh' => $row->dateOfBirth ? \Illuminate\Support\Carbon::parse($row->dateOfBirth)->format('d/m/Y') : '',
                  'Giới tính' => $row->gender, 'Điện thoại' => $row->phone, 'Phụ huynh' => $row->parentName,
                  'SĐT phụ huynh' => $row->parentPhone, 'Địa chỉ' => $row->address,
                ] as $label => $value)
                  @if (filled($value))
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                  @endif
                @endforeach
              </dl>
              @if ($rowErrors !== [])
                <ul class="adm-errs">
                  @foreach ($rowErrors as $message)
                    <li>{{ $message }}</li>
                  @endforeach
                </ul>
              @endif
            </li>
          @endforeach
        </ol>
        <p class="imp-none adm-muted">Không có dòng nào thuộc nhóm này.</p>
      </div>
    </section>
  @endif
@endif
</div>
@endsection
