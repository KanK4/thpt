{{--
  Ô nhập mật khẩu có nút con mắt. Tham số:
  id, label, autocomplete (bắt buộc); name, autofocus, minlength, invalid, describedby (tùy chọn).
--}}
<label for="{{ $id }}">{{ $label }}</label>
<div class="password-field">
  <input id="{{ $id }}" name="{{ $name ?? $id }}" type="password" autocomplete="{{ $autocomplete }}" required
    @if (! empty($autofocus)) autofocus @endif
    @if (! empty($minlength)) minlength="{{ $minlength }}" @endif
    @if (! empty($invalid)) aria-invalid="true" @endif
    @if (! empty($describedby)) aria-describedby="{{ $describedby }}" @endif>
  <button type="button" class="toggle-password" aria-label="Hiện mật khẩu" aria-pressed="false" aria-controls="{{ $id }}">
    <svg class="eye-on" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
    <svg class="eye-off" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 4.06-5.06M9.9 4.24A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
  </button>
</div>
