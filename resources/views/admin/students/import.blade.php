@extends('layouts.admin')

@section('title', 'Nhập danh sách học sinh')

@section('content')
@if ($result ?? null)
  <div class="tch-card mb-3">
    <h1 class="h4 fw-bold mb-2">Đã nhập {{ count($result) }} học sinh</h1>
    <p class="mb-2">
      <strong>Mật khẩu chỉ hiện một lần ở trang này.</strong> Hãy tải tệp CSV về và gửi cho học sinh, phụ huynh.
      Sau khi tải hoặc rời trang, hệ thống không còn lưu mật khẩu dạng chữ.
    </p>
    <a class="btn btn-primary" href="{{ route('admin.students.import.download') }}">Tải CSV tài khoản và mật khẩu</a>
  </div>

  <div class="tch-card">
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead>
          <tr>
            <th scope="col">Mã</th>
            <th scope="col">Họ tên</th>
            <th scope="col">Lớp</th>
            <th scope="col">Tài khoản học sinh</th>
            <th scope="col">Mật khẩu học sinh</th>
            <th scope="col">Tài khoản phụ huynh</th>
            <th scope="col">Mật khẩu phụ huynh</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($result as $item)
            <tr>
              <td>{{ $item['student_code'] }}</td>
              <td>{{ $item['full_name'] }}</td>
              <td>{{ $item['class_name'] }}</td>
              <td>{{ $item['student_username'] }}</td>
              <td><code>{{ $item['student_password'] }}</code></td>
              <td>{{ $item['parent_username'] }}</td>
              <td><code>{{ $item['parent_password'] }}</code></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@else
  <div class="tch-card mb-3">
    <h1 class="h4 fw-bold mb-2">Nhập danh sách học sinh</h1>
    <p class="text-secondary mb-2">
      Tải lên tệp CSV (UTF-8). Cột bắt buộc: ma_hoc_sinh, ho_ten, ngay_sinh (dd/mm/yyyy hoặc yyyy-mm-dd), lop.
      Cột tùy chọn: gioi_tinh (Nam hoặc Nữ), so_dien_thoai. Chỉ tạo học sinh mới, xếp vào lớp của năm học hiện tại.
    </p>
    <p class="text-secondary mb-2">
      Mỗi học sinh được tạo kèm tài khoản học sinh (HS + mã) và tài khoản phụ huynh (PH + mã) với mật khẩu ngẫu nhiên.
    </p>
    <p class="mb-0"><a href="{{ route('admin.students.import.template') }}">Tải tệp CSV mẫu</a></p>
  </div>

  <div class="tch-card mb-3">
    <form method="POST" action="{{ route('admin.students.import.store') }}" enctype="multipart/form-data">
      @csrf
      <label class="form-label" for="file">Tệp CSV</label>
      <input class="form-control mb-3" type="file" id="file" name="file" accept=".csv,.txt" required>
      <button class="btn btn-primary" type="submit">Tải lên và kiểm tra</button>
    </form>
  </div>

  @if ($report)
    <div class="tch-card mb-3">
      <h2 class="h5 fw-bold mb-2">Kết quả kiểm tra</h2>
      <ul class="mb-2">
        <li>Tổng số dòng: {{ $report->total() }}</li>
        <li>Hợp lệ: {{ $report->validCount() }}</li>
        <li>Có lỗi: {{ $report->invalidCount() }}</li>
      </ul>
      @if ($report->isValid())
        <p class="mb-2">Tệp hợp lệ. Bấm nút dưới để ghi {{ $report->total() }} học sinh vào hệ thống (tất cả hoặc không gì cả).</p>
        <form method="POST" action="{{ route('admin.students.import.confirm') }}">
          @csrf
          <button class="btn btn-primary" type="submit">Xác nhận nhập {{ $report->total() }} học sinh</button>
        </form>
      @elseif ($report->total() === 0)
        <p class="mb-0">Tệp không có dòng dữ liệu nào.</p>
      @else
        <p class="mb-0">Hãy sửa các dòng lỗi trong tệp rồi tải lên lại.</p>
      @endif
    </div>

    <div class="tch-card">
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th scope="col">Dòng</th>
              <th scope="col">Mã</th>
              <th scope="col">Họ tên</th>
              <th scope="col">Ngày sinh</th>
              <th scope="col">Giới tính</th>
              <th scope="col">Điện thoại</th>
              <th scope="col">Lớp</th>
              <th scope="col">Trạng thái</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($report->rows as $row)
              @php $rowErrors = $report->errorsFor($row->line); @endphp
              <tr>
                <td>{{ $row->line }}</td>
                <td>{{ $row->studentCode }}</td>
                <td>{{ $row->fullName }}</td>
                <td>{{ $row->dateOfBirth ? \Illuminate\Support\Carbon::parse($row->dateOfBirth)->format('d/m/Y') : '' }}</td>
                <td>{{ $row->gender }}</td>
                <td>{{ $row->phone }}</td>
                <td>{{ $row->className }}</td>
                <td>
                  @if ($rowErrors === [])
                    Hợp lệ
                  @else
                    <strong>Lỗi:</strong>
                    <ul class="mb-0 ps-3">
                      @foreach ($rowErrors as $message)
                        <li>{{ $message }}</li>
                      @endforeach
                    </ul>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif
@endif
@endsection