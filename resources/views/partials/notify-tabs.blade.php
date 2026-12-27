{{-- Thanh chọn nhóm thông báo --}}
<link rel="stylesheet" href="{{ asset('css/notify-tabs.css') }}">
<nav class="ntab" aria-label="Nhóm thông báo">
  @foreach (['' => 'Tất cả'] + $groupLabels as $key => $label)
    @php $unreadInGroup = $key === '' ? array_sum($groupUnread) : ($groupUnread[$key] ?? 0); @endphp
    <a href="{{ route('notifications.index', array_filter(['nhom' => $key, 'loc' => request()->query('loc')])) }}" @if ($group === $key) aria-current="page" @endif>
      {{ $label }}@if ($unreadInGroup > 0)<b>{{ $unreadInGroup }}<span class="visually-hidden sr"> chưa đọc</span></b>@endif
    </a>
  @endforeach
</nav>
