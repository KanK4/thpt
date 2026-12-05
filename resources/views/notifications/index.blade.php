@extends($layout)

@section('title', 'Thông báo')

@section('content')
@php
    $plain = $layout === 'layouts.student';
@endphp

@if ($plain)
  <div class="head">
    <div>
      <h1>Thông báo</h1>
      <p class="muted">Tin mới dành cho bạn</p>
    </div>
  </div>

  @if (session('status'))
    <div class="ds-alert ds-alert--ok" role="status">
      <svg class="i" aria-hidden="true"><use href="#info"/></svg>
      <div><b>Đã xong</b><p>{{ session('status') }}</p></div>
    </div>
  @endif
@else
  <h1 class="h4 fw-bold mb-3">Thông báo</h1>
@endif

<section class="{{ $plain ? 'ds-card' : 'tch-card mb-3' }}" aria-labelledby="h-notes">
  <h2 id="h-notes" @if (! $plain) class="h5 fw-bold" @endif>Thông báo gần đây</h2>
  @if ($items === [])
    <p class="muted">Chưa có thông báo nào.</p>
  @elseif ($plain)
    <ul class="inbox">
      @foreach ($items as $item)
        <li class="inbox-item @if (! $item->isRead()) is-unread @endif">
          <div class="inbox-head">
            <b>@if (! $item->isRead())<span class="dot" aria-hidden="true"></span>@endif{{ $item->title }}</b>
            <span class="ds-badge @if ($item->isRead()) ds-badge--ok @endif">{{ $item->isRead() ? 'Đã đọc' : 'Chưa đọc' }}</span>
          </div>
          <small class="muted">{{ $item->type->label() }} · {{ $item->createdAt->format('d/m/Y H:i') }}</small>
          @if ($item->body)
            <p>{{ $item->body }}</p>
          @endif
          @if (! $item->isRead())
            <form method="POST" action="{{ route('notifications.read', $item->announcementId) }}">
              @csrf
              <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit">Đánh dấu đã đọc</button>
            </form>
          @endif
        </li>
      @endforeach
    </ul>
  @else
    <ul class="list-unstyled mb-0">
      @foreach ($items as $item)
        <li class="border-top py-3">
          <div class="row">
            <b>{{ $item->title }}</b>
            <span class="chip">{{ $item->isRead() ? 'Đã đọc' : 'Chưa đọc' }}</span>
          </div>
          <small>{{ $item->type->label() }} · {{ $item->createdAt->format('d/m/Y H:i') }}</small>
          @if ($item->body)
            <small>{{ $item->body }}</small>
          @endif
          @if (! $item->isRead())
            <form method="POST" action="{{ route('notifications.read', $item->announcementId) }}">
              @csrf
              <button type="submit" class="btn btn-sm btn-outline-primary">Đánh dấu đã đọc</button>
            </form>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>
@endsection