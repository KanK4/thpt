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
    <div class="alert a-goal" role="status"><div><b>Đã xong</b><p>{{ session('status') }}</p></div></div>
  @endif
@else
  <h1 class="h4 fw-bold mb-3">Thông báo</h1>
@endif

<section class="{{ $plain ? 'card' : 'tch-card mb-3' }}" aria-labelledby="h-notes">
  <h2 id="h-notes" @if (! $plain) class="h5 fw-bold" @endif>Thông báo gần đây</h2>
  @if ($items === [])
    <p class="muted">Chưa có thông báo nào.</p>
  @else
    <ul class="{{ $plain ? 'list' : 'list-unstyled mb-0' }}">
      @foreach ($items as $item)
        <li @if (! $plain) class="border-top py-3" @endif>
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
              <button type="submit" @if (! $plain) class="btn btn-sm btn-outline-primary" @endif>Đánh dấu đã đọc</button>
            </form>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>
@endsection