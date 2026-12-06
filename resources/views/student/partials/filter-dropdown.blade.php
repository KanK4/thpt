@php
    $active = collect($items)->firstWhere('active', true);
@endphp
<details class="me-menu fdd">
  <summary class="fdd-btn" aria-label="{{ $title }}: đang chọn {{ $active['label'] ?? 'chưa chọn' }}">
    <span class="fdd-text"><small>{{ $title }}:</small> <b>{{ $active['label'] ?? '—' }}</b></span>
    <svg class="i chev" aria-hidden="true"><use href="#chev"/></svg>
  </summary>
  <ul class="me-list">
    @foreach ($items as $item)
      <li>
        @if ($item['available'])
          <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="true" @endif>{{ $item['label'] }}</a>
        @else
          <span class="fdd-off" aria-disabled="true">{{ $item['label'] }} <small>· chưa có điểm</small></span>
        @endif
      </li>
    @endforeach
  </ul>
</details>