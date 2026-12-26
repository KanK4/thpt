@extends('layouts.teacher')

@section('title', 'Liên lạc phụ huynh lớp '.$class->name)

@section('content')
<link rel="stylesheet" href="{{ asset('css/teacher-extra.css') }}">
<link rel="stylesheet" href="{{ asset('css/contacts.css') }}">
@include('teacher.homeroom._tabs', ['active' => 'contacts'])

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Liên lạc phụ huynh lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill"><strong>{{ $summary['total'] }}</strong> học sinh</span>
          <span class="tch-meta-pill"><strong>{{ $summary['with_account'] }}</strong> có tài khoản phụ huynh</span>
          <span class="tch-meta-pill"><strong>{{ $summary['without_account'] }}</strong> chưa có tài khoản</span>
          <span class="tch-meta-pill"><strong>{{ $summary['never_logged'] }}</strong> chưa đăng nhập lần nào</span>
        </div>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-primary" href="{{ route('teacher.homeroom.contacts.export', $class) }}">Tải CSV</a>
      <a class="tch-back-link" href="{{ route('teacher.homeroom.show', $class) }}">Về lớp chủ nhiệm</a>
    </div>
  </div>
</div>

<p class="text-secondary small mb-3">
  Bấm vào số điện thoại để gọi. Số phụ huynh còn trống thì nhờ quản trị bổ sung trong hồ sơ học sinh. Phụ huynh "chưa đăng nhập lần nào" thường chưa biết thông báo của nhà trường: hãy nhắc trực tiếp.
  Danh sách chỉ dành cho giáo viên chủ nhiệm, không gồm mật khẩu.
</p>

@if ($rows === [])
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Lớp chưa có học sinh nào.</p>
  </div>
@else
  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-contacts">
    <div class="tch-card-header">
      <h2 id="h-contacts" class="tch-card-header-title"><span>Danh sách lớp</span></h2>
      <span class="tch-meta-pill">{{ $summary['total'] }} học sinh</span>
    </div>
    <div class="table-responsive" role="region" aria-label="Danh sách liên lạc phụ huynh" tabindex="0" style="max-height: 40rem; overflow: auto;">
      <table class="table align-middle mb-0 ct-table">
        <caption class="visually-hidden">Liên lạc phụ huynh lớp {{ $class->name }}</caption>
        <thead>
          <tr>
            <th scope="col">Học sinh</th>
            <th scope="col">Phụ huynh</th>
            <th scope="col">Tài khoản</th>
            <th scope="col">SĐT phụ huynh</th>
            <th scope="col">SĐT học sinh</th>
            <th scope="col">Đăng nhập gần nhất</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>
              <th scope="row">
                <span class="score-code">{{ $row['student']->student_code }}</span>
                <span class="fw-semibold ms-1">{{ $row['student']->full_name }}</span>
              </th>
              <td data-label="Phụ huynh">
                @if ($row['parent_name'] === null)
                  <span class="ds-badge">Chưa có tài khoản</span>
                @else
                  {{ $row['parent_name'] }}
                @endif
              </td>
              <td data-label="Tài khoản">{{ $row['parent_username'] ?? '—' }}@if ($row['parent_username'] !== null && ! $row['parent_active']) <span class="ds-badge">Đang bị khóa</span>@endif</td>
              @foreach (['SĐT phụ huynh' => $row['parent_phone'], 'SĐT học sinh' => $row['phone']] as $label => $number)
                <td data-label="{{ $label }}">@if ($number)<a class="ct-tel" href="tel:{{ preg_replace('/[^0-9+]/', '', $number) }}">{{ $number }}</a>@else — @endif</td>
              @endforeach
              <td data-label="Đăng nhập gần nhất">
                @if ($row['parent_name'] === null)
                  —
                @elseif ($row['last_login'] === null)
                  <span class="ds-badge">Chưa đăng nhập</span>
                @else
                  {{ $row['last_login']->format('d/m/Y H:i') }}
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/teacher-extra.js') }}" defer></script>
@endpush
