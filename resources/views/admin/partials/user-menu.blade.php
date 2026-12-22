<details class="tch-user-menu">
  <summary class="tch-user-chip">
    @include('partials.avatar', ['user' => auth()->user(), 'initials' => auth()->user()->initials(), 'class' => 'tch-user-avatar', 'px' => 28])
    <span class="tch-user-name">{{ auth()->user()->full_name }}</span>
    <span class="tch-user-role">{{ auth()->user()->role->label() }}</span>
  </summary>
  <ul class="tch-user-list">
    <li><a href="{{ route('profile.show') }}">Cá nhân</a></li>
    <li><a href="{{ route('notifications.index') }}">Thông báo</a></li>
    <li><a href="{{ route('profile.show') }}#doi-mat-khau">Đổi mật khẩu</a></li>
    <li>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Đăng xuất</button>
      </form>
    </li>
  </ul>
</details>
