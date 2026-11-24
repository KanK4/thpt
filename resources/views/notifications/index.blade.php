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
@else
  <h1 class="h4 fw-bold mb-3">Thông báo</h1>
@endif

<section class="{{ $plain ? 'card' : 'tch-card mb-3' }}" aria-labelledby="h-notes">
  <h2 id="h-notes" @if (! $plain) class="h5 fw-bold" @endif>Thông báo gần đây</h2>
  <p class="muted">Chưa có thông báo nào.</p>
</section>
@endsection