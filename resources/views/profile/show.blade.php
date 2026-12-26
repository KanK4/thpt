@extends($layout)

@section('title', 'Cá nhân')

@section('content')
@php
    // Layout học sinh dùng design.css + student.css; hai layout còn lại dùng Bootstrap và tự hiện thông báo.
    $plain = $layout === 'layouts.student';
    $card = $plain ? 'ds-card' : 'tch-card mb-3';
    $field = $plain ? '' : 'form-control';
    $label = $plain ? '' : 'form-label fw-semibold';
    $button = $plain ? 'ds-btn ds-btn--primary' : 'btn btn-primary';
    $rows = ['Họ tên' => $user->full_name, 'Tên đăng nhập' => $user->username, 'Vai trò' => $user->role->label()] + $details;
    $min = config('security.min_password_length');

    // Avatar: chữ cái đầu của họ và tên (giống khối người dùng ở góc phải).
    $words = preg_split('/\s+/u', trim($user->full_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = $words === []
        ? ''
        : mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr($words[array_key_last($words)], 0, 1) : ''));
    $inHead = ['Họ tên', 'Vai trò']; // đã hiện ở đầu thẻ, không lặp lại trong danh sách

    $avatarUrl = $user->avatarUrl();
    // Lỗi ảnh đại diện hiện riêng, không lẫn vào khung lỗi đổi mật khẩu.
    $passwordErrors = collect($errors->getMessages())->except('avatar')->flatten()->values()->all();
@endphp

@if ($layout === 'layouts.admin')
  {{-- Admin có giao diện riêng; học sinh, phụ huynh, giáo viên giữ nguyên phần bên dưới. --}}
  @include('profile._admin')
@else
@if ($plain)
  <link rel="stylesheet" href="{{ asset('css/student-pages.css') }}">
  <div class="head">
    <div>
      <h1>Cá nhân</h1>
      <p class="muted">Thông tin tài khoản, ảnh đại diện và đổi mật khẩu</p>
    </div>
  </div>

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
@else
  <link rel="stylesheet" href="{{ asset('css/teacher-account.css') }}">
  @push('scripts')
    <script src="{{ asset('js/teacher-account.js') }}" defer></script>
  @endpush
  <h1 class="h4 fw-bold mb-3">Cá nhân</h1>
@endif

<div class="{{ $plain ? 'profile-layout' : 'ta-profile' }}">
  <section class="{{ $card }}" aria-labelledby="h-info">
    @if ($plain)
      <h2 id="h-info" class="sr">Thông tin tài khoản</h2>
      <div class="profile-head">
        @include('partials.avatar', ['user' => $user, 'initials' => $initials, 'class' => 'av av--lg', 'px' => 72])
        <div class="profile-id">
          <p class="profile-name">{{ $user->full_name }}</p>
          <span class="ds-badge">{{ $user->role->label() }}</span>
        </div>
      </div>

      <div class="avatar-box">
        <form class="avatar-form" method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data" aria-label="Ảnh đại diện">
          @csrf
          <input class="avatar-file sr" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="avatar-note avatar-name" @if ($errors->has('avatar')) aria-invalid="true" @endif>
          <div class="avatar-row">
            <label class="ds-btn ds-btn--outline ds-btn--sm" for="avatar">Chọn ảnh</label>
            <span class="avatar-name" id="avatar-name" data-avatar-name>Chưa chọn ảnh</span>
            <button class="ds-btn ds-btn--primary ds-btn--sm" type="submit" data-avatar-submit>Tải lên</button>
            @if ($avatarUrl)
              <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" form="avatar-delete">Xóa ảnh</button>
            @endif
          </div>
          <p class="note" id="avatar-note">JPG, PNG hoặc WebP, tối đa 2 MB. Ảnh chỉ hiện với riêng bạn.</p>
        </form>
        @if ($avatarUrl)
          <form id="avatar-delete" method="POST" action="{{ route('profile.avatar.destroy') }}" onsubmit="return confirm('Xóa ảnh đại diện? Avatar sẽ quay về chữ cái.');">
            @csrf
            @method('DELETE')
          </form>
        @endif
      </div>

      <dl class="info-list">
        @foreach ($rows as $name => $value)
          @continue(in_array($name, $inHead, true))
          <div><dt>{{ $name }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
      </dl>
    @else
      <h2 id="h-info" class="h5 fw-bold">Thông tin tài khoản</h2>
      @foreach ($rows as $name => $value)
        <p><b>{{ $name }}:</b> {{ $value }}</p>
      @endforeach

      <h3 class="h6 fw-bold mt-4">Ảnh đại diện</h3>
      <div class="d-flex align-items-center gap-3 mb-2">
        @if ($avatarUrl)
          <img class="rounded-circle object-fit-cover" src="{{ $avatarUrl }}" alt="Ảnh đại diện hiện tại" width="72" height="72">
        @endif
        <form method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data">
          @csrf
          <label class="form-label fw-semibold" for="avatar">Chọn ảnh mới</label>
          <input class="form-control mb-2 @error('avatar') is-invalid @enderror" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="avatar-note">
          <p class="small text-secondary mb-2" id="avatar-note">JPG, PNG hoặc WebP, tối đa 2 MB. Ảnh chỉ hiện với riêng bạn.</p>
          <button class="btn btn-primary btn-sm" type="submit">Tải ảnh lên</button>
        </form>
      </div>
      @if ($avatarUrl)
        <form method="POST" action="{{ route('profile.avatar.destroy') }}" onsubmit="return confirm('Xóa ảnh đại diện?');">
          @csrf
          @method('DELETE')
          <button class="btn btn-outline-danger btn-sm" type="submit">Xóa ảnh</button>
        </form>
      @endif
    @endif
  </section>

  <section id="doi-mat-khau" class="{{ $card }}" aria-labelledby="h-password">
    <h2 id="h-password" @if (! $plain) class="h5 fw-bold" @endif>Đổi mật khẩu</h2>
    <form @if ($plain) class="pw-form" @endif method="POST" action="{{ route('password.update') }}">
      @csrf
      @method('PUT')
      @if ($plain)
        <div class="field">
          @include('partials.password-field', ['id' => 'current_password', 'name' => 'current_password', 'label' => 'Mật khẩu hiện tại', 'autocomplete' => 'current-password', 'invalid' => $errors->has('current_password')])
        </div>
        <div class="field">
          @include('partials.password-field', ['id' => 'password', 'name' => 'password', 'label' => 'Mật khẩu mới', 'autocomplete' => 'new-password', 'minlength' => $min, 'invalid' => $errors->has('password')])
          <p class="note">Tối thiểu {{ $min }} ký tự và phải khác mật khẩu hiện tại.</p>
        </div>
        <div class="field">
          @include('partials.password-field', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Nhập lại mật khẩu mới', 'autocomplete' => 'new-password'])
        </div>
      @else
        <p>
          <label class="{{ $label }}" for="current_password">Mật khẩu hiện tại</label><br>
          <input class="{{ $field }}" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </p>
        <p>
          <label class="{{ $label }}" for="password">Mật khẩu mới</label><br>
          <input class="{{ $field }}" id="password" name="password" type="password" autocomplete="new-password" minlength="{{ $min }}" required>
        </p>
        <p>
          <label class="{{ $label }}" for="password_confirmation">Nhập lại mật khẩu mới</label><br>
          <input class="{{ $field }}" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </p>
      @endif
      <button class="{{ $button }}" type="submit">Đổi mật khẩu</button>
    </form>
    @if (! $plain)
      <p class="note">Mật khẩu mới dài tối thiểu {{ $min }} ký tự và phải khác mật khẩu hiện tại.</p>
    @endif
  </section>
</div>

@if ($plain)
  @push('scripts')
    <script src="{{ asset('js/password-toggle.js') }}"></script>
    <script src="{{ asset('js/avatar-picker.js') }}"></script>
    <script src="{{ asset('js/student-pages.js') }}" defer></script>
  @endpush
@endif
@endif
@endsection