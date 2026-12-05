@extends('layouts.admin')

@section('title', 'Trợ lý AI')

@section('content')
<div class="ds-banner mb-3">
  <div>
    <h1>Trợ lý AI</h1>
    <p>
      Khi bật, học sinh của trường dùng được Trợ lý AI để hỏi về điểm đã công bố, cách ôn tập và mục tiêu.
      Khi tắt, trang Trợ lý AI của học sinh chỉ báo "Trợ lý AI đang tắt". Mỗi lần đổi đều được ghi vào nhật ký.
    </p>
  </div>
</div>

<div class="tch-card d-flex flex-wrap align-items-center justify-content-between gap-3">
  <p class="mb-0">
    Trạng thái hiện tại:
    @if ($enabled)
      <span class="ds-badge ds-badge--ok">Đang bật</span>
    @else
      <span class="ds-badge ds-badge--warn">Đang tắt</span>
    @endif
  </p>

  <form method="POST" action="{{ route('admin.ai.update') }}">
    @csrf
    <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
    <button class="ds-btn {{ $enabled ? 'ds-btn--danger' : 'ds-btn--primary' }}" type="submit">{{ $enabled ? 'Tắt Trợ lý AI' : 'Bật Trợ lý AI' }}</button>
  </form>
</div>
@endsection