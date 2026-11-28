@extends('layouts.admin')

@section('title', 'Trợ lý AI')

@section('content')
<div class="tch-card mb-3">
  <h1 class="h4 fw-bold mb-2">Trợ lý AI</h1>
  <p class="mb-0 text-secondary">
    Khi bật, học sinh của trường dùng được Trợ lý AI để hỏi về điểm đã công bố, cách ôn tập và mục tiêu.
    Khi tắt, trang Trợ lý AI của học sinh chỉ báo "Trợ lý AI đang tắt". Mỗi lần đổi đều được ghi vào nhật ký.
  </p>
</div>

<div class="tch-card">
  <p class="mb-3">
    Trạng thái hiện tại: <strong>{{ $enabled ? 'Đang bật' : 'Đang tắt' }}</strong>
  </p>

  <form method="POST" action="{{ route('admin.ai.update') }}">
    @csrf
    <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
    <button class="btn btn-primary" type="submit">{{ $enabled ? 'Tắt Trợ lý AI' : 'Bật Trợ lý AI' }}</button>
  </form>
</div>
@endsection