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
@endphp

@if ($plain)
  <div class="head">
    <div>
      <h1>Cá nhân</h1>
      <p class="muted">Thông tin tài khoản và đổi mật khẩu</p>
    </div>
  </div>

  @if (session('status'))
    <div class="ds-alert ds-alert--ok" role="status">
      <svg class="i" aria-hidden="true"><use href="#info"/></svg>
      <div><b>Đã xong</b><p>{{ session('status') }}</p></div>
    </div>
  @endif

  @if ($errors->any())
    <div class="ds-alert ds-alert--bad" role="alert">
      <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
      <div>
        <b>Chưa đổi được mật khẩu</b>
        @foreach ($errors->all() as $message)
          <p>{{ $message }}</p>
        @endforeach
      </div>
    </div>
  @endif
@else
  <h1 class="h4 fw-bold mb-3">Cá nhân</h1>
@endif

<div @if ($plain) class="profile-layout" @endif>
  <section class="{{ $card }}" aria-labelledby="h-info">
    @if ($plain)
      <h2 id="h-info" class="sr">Thông tin tài khoản</h2>
      <div class="profile-head">
        <span class="av av--lg" aria-hidden="true">{{ $initials }}</span>
        <div class="profile-id">
          <p class="profile-name">{{ $user->full_name }}</p>
          <span class="ds-badge">{{ $user->role->label() }}</span>
        </div>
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
  @endpush
@endif
@endsection