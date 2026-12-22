@extends('layouts.admin')

@section('title', 'Nhập thời khóa biểu lớp')

@section('content')
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-upload"/></svg></span>
    <div>
      <h1>Nhập thời khóa biểu lớp</h1>
      <p>Tải mẫu Excel về, điền thời khóa biểu rồi tải lên. Hệ thống kiểm tra từng dòng rồi mới ghi. Lớp nào có trong tệp sẽ được thay toàn bộ thời khóa biểu của học kỳ đã chọn.</p>
    </div>
  </div>
  <div class="adm-banner-actions">
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.import.template.xlsx') }}">Tải mẫu Excel</a>
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.import.template') }}">Tải mẫu CSV</a>
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.index') }}">Về lưới</a>
  </div>
</div>

@if ($preview)
  <section class="adm-card adm-reveal mb-3" aria-labelledby="pv-h">
    <div class="adm-card-head">
      <h2 id="pv-h">Kết quả kiểm tra · học kỳ {{ $preview['semester']->number }}</h2>
      <span class="ds-badge {{ $preview['errors'] === [] ? 'ds-badge--ok' : 'ds-badge--bad' }}">{{ $preview['errors'] === [] ? 'Hợp lệ' : count($preview['errors']).' lỗi' }}</span>
    </div>
    <div class="adm-card-body">
      @if ($preview['errors'] === [])
        <p class="mb-2"><b>{{ count($preview['rows']) }}</b> tiết của <b>{{ count($preview['classes']) }}</b> lớp ({{ implode(', ', $preview['classes']) }}) sẽ được ghi. Thời khóa biểu cũ của các lớp này ở học kỳ {{ $preview['semester']->number }} sẽ bị thay thế.</p>
        <div class="adm-tablewrap mb-3">
          <table class="adm-table">
            <thead><tr><th>Dòng</th><th>Lớp</th><th>Thứ</th><th>Tiết</th><th>Môn</th><th>Giáo viên</th><th>Phòng</th></tr></thead>
            <tbody>
              @foreach (array_slice($preview['rows'], 0, 40) as $r)
                <tr><td>{{ $r['line'] }}</td><td>{{ $r['class_name'] }}</td><td>{{ $r['day'] === 7 ? 'CN' : $r['day'] + 1 }}</td><td>{{ $r['period_number'] }}</td><td>{{ $r['subject_name'] }}</td><td>{{ $r['teacher_name'] }}</td><td>{{ $r['room_name'] ?? '—' }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @if (count($preview['rows']) > 40)<p class="adm-muted small">Chỉ hiện 40 dòng đầu.</p>@endif
        <form method="POST" action="{{ route('admin.timetable.classes.import.confirm') }}" data-confirm="Ghi {{ count($preview['rows']) }} tiết và thay thế thời khóa biểu cũ của {{ count($preview['classes']) }} lớp?" data-confirm-title="Xác nhận nhập" data-confirm-ok="Ghi vào hệ thống">
          @csrf
          <input type="hidden" name="token" value="{{ $preview['token'] }}">
          <button class="ds-btn ds-btn--primary" type="submit">Xác nhận và ghi</button>
          <a class="ds-btn ds-btn--soft" href="{{ route('admin.timetable.classes.import') }}">Hủy</a>
        </form>
      @else
        <p class="mb-2">Chưa ghi gì vào hệ thống. Hãy sửa các lỗi dưới đây trong tệp rồi tải lại ({{ $preview['total'] }} dòng dữ liệu đã đọc).</p>
        <div class="adm-tablewrap">
          <table class="adm-table">
            <thead><tr><th style="width:5rem">Dòng</th><th>Lỗi</th></tr></thead>
            <tbody>
              @foreach (array_slice($preview['errors'], 0, 100) as $err)
                <tr><td>{{ $err['line'] }}</td><td>{{ $err['message'] }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @if (count($preview['errors']) > 100)<p class="adm-muted small mt-2">Chỉ hiện 100 lỗi đầu.</p>@endif
      @endif
    </div>
  </section>
@endif

<div class="row g-3">
  <div class="col-lg-7">
    <form class="adm-card h-100 adm-reveal" method="POST" action="{{ route('admin.timetable.classes.import.preview') }}" enctype="multipart/form-data">
      @csrf
      <div class="adm-card-body d-grid gap-3">
        <div>
          <label class="ds-label" for="hk">Nhập vào học kỳ</label>
          <select class="form-select" id="hk" name="hk">
            @foreach ($semesters as $s)
              <option value="{{ $s->id }}" @selected((int) old('hk', $preview['semester']->id ?? 0) === $s->id)>Học kỳ {{ $s->number }}</option>
            @endforeach
          </select>
        </div>
        <label class="adm-drop" for="file">
          <span class="adm-drop-ico" aria-hidden="true"><svg class="i"><use href="#a-upload"/></svg></span>
          <strong>Tệp Excel hoặc CSV</strong>
          <span class="adm-drop-hint adm-muted">Kéo thả tệp vào đây hoặc bấm để chọn (.xlsx, .csv, .txt, tối đa {{ $maxKb }} KB)</span>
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
          <p class="adm-muted small mb-2">Cột bắt buộc (UTF-8, dấu phẩy hoặc chấm phẩy):</p>
          <div class="adm-codes"><code>lop</code><code>thu</code><code>tiet</code><code>mon</code><code>ma_gv</code></div>
          <p class="adm-muted small mt-2 mb-2">Cột tùy chọn:</p>
          <div class="adm-codes"><code>phong</code></div>
        </div>
        <ul class="adm-muted small mb-0 ps-3">
          <li><b>thu</b>: 2 đến 7 (thứ Hai đến thứ Bảy) hoặc CN.</li>
          <li><b>tiet</b>: số tiết đã khai báo của trường.</li>
          <li><b>mon</b>: mã môn hoặc tên môn; <b>ma_gv</b>: mã giáo viên.</li>
          <li>Giáo viên phải đã được phân công dạy môn đó cho lớp đó.</li>
          <li>Mẹo: bấm "Xuất CSV" ở trang lưới để lấy thời khóa biểu hiện tại, sửa trong Excel rồi nhập lại.</li>
        </ul>
      </div>
    </section>
  </div>
</div>
@endsection
