{{-- Ba ô đổi mật khẩu + thanh 4 vạch + điều kiện. Dùng chung cho cả 4 phân quyền. Cần $min. --}}
<link rel="stylesheet" href="{{ asset('css/password.css') }}">
<div class="pwx" data-pwx data-min="{{ $min }}">
  <div class="pwx-field">
    @include('partials.password-field', ['id' => 'current_password', 'name' => 'current_password', 'label' => 'Mật khẩu hiện tại', 'autocomplete' => 'current-password', 'invalid' => $errors->has('current_password')])
  </div>
  <div class="pwx-field">
    @include('partials.password-field', ['id' => 'password', 'name' => 'password', 'label' => 'Mật khẩu mới', 'autocomplete' => 'new-password', 'minlength' => $min, 'invalid' => $errors->has('password')])
    <div class="pwx-meter" data-level="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
    <p class="pwx-level" aria-live="polite"></p>
  </div>
  <div class="pwx-field">
    @include('partials.password-field', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Nhập lại mật khẩu mới', 'autocomplete' => 'new-password'])
  </div>
  <ul class="pwx-rules" aria-live="polite">
    <li data-rule="length">Tối thiểu {{ $min }} ký tự</li>
    <li data-rule="different">Khác mật khẩu hiện tại</li>
    <li data-rule="match">Hai lần nhập trùng nhau</li>
  </ul>
</div>
<script src="{{ asset('js/password-toggle.js') }}" defer></script>
<script src="{{ asset('js/password-meter.js') }}" defer></script>
