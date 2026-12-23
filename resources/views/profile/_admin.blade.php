{{-- Trang Cá nhân của quản trị. Lỗi và thông báo "đã xong" do layouts.admin hiện sẵn. --}}
@push('head')
  <link rel="stylesheet" href="{{ asset('css/admin-profile.css') }}">
  <script src="{{ asset('js/password-toggle.js') }}" defer></script>
  <script src="{{ asset('js/avatar-picker.js') }}" defer></script>
  <script src="{{ asset('js/admin-profile.js') }}" defer></script>
@endpush

<div class="ap">
  <section class="ap-id" aria-labelledby="h-info">
    <div class="ap-cover" aria-hidden="true"></div>
    <div class="ap-id-body">
      <div data-ap-avatar>
        @include('partials.avatar', ['user' => $user, 'initials' => $initials, 'class' => 'ap-av', 'px' => 112])
      </div>
      <h1 id="h-info">{{ $user->full_name }}</h1>
      <span class="ds-badge">{{ $user->role->label() }}</span>

      <dl class="ap-facts">
        <dt>Tên đăng nhập</dt>
        <dd>{{ $user->username }}</dd>
      </dl>

      <form class="ap-upload" method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data" aria-label="Ảnh đại diện">
        @csrf
        <input class="ap-file visually-hidden" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="avatar-note avatar-name">
        <label class="ap-drop" for="avatar" data-ap-drop>
          <b>Chọn ảnh mới</b>
          <span id="avatar-name" data-avatar-name>Chưa chọn ảnh</span>
        </label>
        <p class="ap-note" id="avatar-note">JPG, PNG hoặc WebP, tối đa 2 MB. Ảnh chỉ hiện với riêng bạn.</p>
        <div class="ap-actions">
          <button class="ds-btn ds-btn--primary" type="submit" data-avatar-submit>Tải ảnh lên</button>
          @if ($avatarUrl)
            <button class="ds-btn ds-btn--danger" type="submit" form="avatar-delete">Xóa ảnh</button>
          @endif
        </div>
      </form>
      @if ($avatarUrl)
        <form id="avatar-delete" method="POST" action="{{ route('profile.avatar.destroy') }}" data-confirm="Avatar sẽ quay về chữ cái đầu của tên." data-confirm-title="Xóa ảnh đại diện?" data-confirm-ok="Xóa" data-confirm-danger="1">
          @csrf
          @method('DELETE')
        </form>
      @endif
    </div>
  </section>

  <section id="doi-mat-khau" class="ap-pass" aria-labelledby="h-password">
    <h2 id="h-password">Đổi mật khẩu</h2>
    <p class="ap-note">Đây là tài khoản quyền cao nhất, hãy đặt mật khẩu dài và không dùng ở nơi khác.</p>

    <form method="POST" action="{{ route('password.update') }}" data-ap-pass data-min="{{ $min }}">
      @csrf
      @method('PUT')
      <div class="ap-field">
        @include('partials.password-field', ['id' => 'current_password', 'name' => 'current_password', 'label' => 'Mật khẩu hiện tại', 'autocomplete' => 'current-password', 'invalid' => $errors->has('current_password')])
      </div>
      <div class="ap-field">
        @include('partials.password-field', ['id' => 'password', 'name' => 'password', 'label' => 'Mật khẩu mới', 'autocomplete' => 'new-password', 'minlength' => $min, 'invalid' => $errors->has('password')])
        <div class="ap-meter" data-level="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
      </div>
      <div class="ap-field">
        @include('partials.password-field', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Nhập lại mật khẩu mới', 'autocomplete' => 'new-password'])
      </div>

      <ul class="ap-rules" aria-live="polite">
        <li data-rule="length">Tối thiểu {{ $min }} ký tự</li>
        <li data-rule="different">Khác mật khẩu hiện tại</li>
        <li data-rule="match">Hai lần nhập trùng nhau</li>
      </ul>

      <button class="ds-btn ds-btn--primary ap-save" type="submit">Đổi mật khẩu</button>
    </form>
  </section>
</div>
