@extends($layout)

@section('title', 'Cá nhân')

@section('content')
@php
    // Layout học sinh dùng design.css + student.css; hai layout còn lại dùng Bootstrap và tự hiện thông báo.
    $plain = $layout === 'layouts.student';
    $rows = ['Họ tên' => $user->full_name, 'Tên đăng nhập' => $user->username] + $details;
    $min = config('security.min_password_length');

    // Avatar: chữ cái đầu của họ và tên (giống khối người dùng ở góc phải).
    $words = preg_split('/\s+/u', trim($user->full_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = $words === []
        ? ''
        : mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr($words[array_key_last($words)], 0, 1) : ''));

    $avatarUrl = $user->avatarUrl();
    // Lỗi ảnh đại diện hiện riêng, không lẫn vào khung lỗi đổi mật khẩu.
    $passwordErrors = collect($errors->getMessages())->except('avatar')->flatten()->values()->all();
@endphp

{{-- Cả 4 phân quyền dùng chung một kiểu thẻ. Layout quản trị và giáo viên tự hiện thông báo. --}}
@if ($plain)
  @if (session('status'))
    <div class="ds-alert ds-alert--ok" role="status">
      <svg class="i" aria-hidden="true"><use href="#info"/></svg>
      <div><b>Đã xong</b><p>{{ session('status') }}</p></div>
    </div>
  @endif

  @if ($errors->has('avatar'))
    <div class="ds-alert ds-alert--bad" role="alert">
      <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
      <div>
        <b>Chưa đổi được ảnh đại diện</b>
        @foreach ($errors->get('avatar') as $message)
          <p>{{ $message }}</p>
        @endforeach
      </div>
    </div>
  @endif

  @if ($passwordErrors !== [])
    <div class="ds-alert ds-alert--bad" role="alert">
      <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
      <div>
        <b>Chưa đổi được mật khẩu</b>
        @foreach ($passwordErrors as $message)
          <p>{{ $message }}</p>
        @endforeach
      </div>
    </div>
  @endif
@endif

<link rel="stylesheet" href="{{ asset('css/profile-fit.css') }}">
<div class="pf-head">
  <h1>Cá nhân</h1>
  <p>Thông tin tài khoản, ảnh đại diện và đổi mật khẩu</p>
</div>

<div class="profile-layout">
  <section id="thong-tin" class="pf-sec" aria-label="Thông tin cá nhân">
    <div class="pf-id">
      @include('partials.avatar', ['user' => $user, 'initials' => $initials, 'class' => 'av av--lg', 'px' => 84])
      <div class="pf-who">
        <p class="profile-name">{{ $user->full_name }}</p>
        <span class="pf-role">{{ $user->role->label() }}</span>
      </div>
      <a class="pf-edit" href="#doi-mat-khau">Đổi ảnh, mật khẩu</a>
    </div>
    <div @class(['pf-cards', 'pf-cards--two' => $groups !== []])>
      <div class="ds-card pf-info">
        <h2>Thông tin cá nhân</h2>
        <dl class="info-list">
          @foreach ($rows as $name => $value)
            <div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>
          @endforeach
        </dl>
      </div>
      @foreach ($groups as $title => $items)
        <div class="ds-card pf-side">
          <h2>{{ $title }}</h2>
          <dl class="info-list pf-group">
            @foreach ($items as $name => $value)
              <div>
                <dt>{{ $name }}</dt>
                @if ($name === 'Lớp đang dạy' && $value !== '—')
                  <dd class="pf-chips">@foreach (explode(' · ', $value) as $chip)<span>{{ $chip }}</span>@endforeach</dd>
                @else
                  <dd>{{ $value }}</dd>
                @endif
              </div>
            @endforeach
          </dl>
          @if ($title === 'Trường học')
            <a class="pf-link" href="{{ route('admin.school.edit') }}">Sửa thông tin trường →</a>
          @endif
        </div>
      @endforeach
    </div>
  </section>

  <section id="doi-mat-khau" class="pf-sec" aria-label="Ảnh đại diện và mật khẩu" @if ($errors->any() || $errors->username->any()) data-pf-open @endif>
    <div class="pf-stack">
    <div class="ds-card pf-photo">
      <h2>Ảnh đại diện</h2>
      <form class="avatar-form" method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data" aria-label="Ảnh đại diện">
        @csrf
        <input class="avatar-file sr visually-hidden" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="avatar-note avatar-name" @if ($errors->has('avatar')) aria-invalid="true" @endif>
        <div class="pf-drop">
          <label class="ds-btn ds-btn--outline" for="avatar">Chọn ảnh</label>
          <span class="avatar-name" id="avatar-name" data-avatar-name>Chưa chọn ảnh</span>
        </div>
        <p class="note" id="avatar-note">JPG, PNG hoặc WebP, tối đa 2 MB. Ảnh chỉ hiện với riêng bạn.</p>
        <div class="pf-actions">
          <button class="ds-btn ds-btn--primary" type="submit" data-avatar-submit>Tải lên</button>
          @if ($avatarUrl)
            <button class="ds-btn ds-btn--danger" type="submit" form="avatar-delete">Xóa ảnh</button>
          @endif
        </div>
      </form>
      @if ($avatarUrl)
        <form id="avatar-delete" method="POST" action="{{ route('profile.avatar.destroy') }}" onsubmit="return confirm('Xóa ảnh đại diện? Avatar sẽ quay về chữ cái.');">
          @csrf
          @method('DELETE')
        </form>
      @endif
    </div>
    @if ($user->role === \App\Enums\Role::Admin)
      <div class="ds-card">
        <h2>Tên đăng nhập</h2>
        @foreach ($errors->username->all() as $message)
          <div class="alert alert-danger py-2" role="alert">{{ $message }}</div>
        @endforeach
        <form method="POST" action="{{ route('profile.username.update') }}">
          @csrf
          @method('PUT')
          <label class="form-label mb-1" for="username">Tên mới</label>
          <input class="form-control mb-2" id="username" name="username" minlength="6" maxlength="50" required autocomplete="username" value="{{ old('username', $user->username) }}">
          <label class="form-label mb-1" for="confirm_password">Mật khẩu hiện tại</label>
          <input class="form-control mb-2" id="confirm_password" name="confirm_password" type="password" required autocomplete="current-password">
          <button class="ds-btn ds-btn--primary w-100 justify-content-center" type="submit">Đổi tên đăng nhập</button>
        </form>
      </div>
    @endif
    </div>
    <div class="ds-card">
      <h2>Đổi mật khẩu</h2>
      <form class="pw-form" method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')
        @include('partials.password-inputs')
        <button class="ds-btn ds-btn--primary" type="submit">Đổi mật khẩu</button>
      </form>
    </div>
  </section>
</div>

<script src="{{ asset('js/avatar-picker.js') }}" defer></script>
<script src="{{ asset('js/profile-tabs.js') }}" defer></script>
@endsection
