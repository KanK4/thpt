@extends('layouts.admin')

@section('title', 'Trợ lý AI')

@section('content')
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#ai"/></svg></span>
    <div>
      <h1>Trợ lý AI</h1>
      <p>
        Khi bật, học sinh của trường dùng được Trợ lý AI để hỏi về điểm đã công bố, cách ôn tập và mục tiêu.
        Khi tắt, trang Trợ lý AI của học sinh chỉ báo "Trợ lý AI đang tắt". Mỗi lần đổi đều được ghi vào nhật ký.
      </p>
    </div>
  </div>
</div>

<div class="adm-ai">
  <section class="adm-card adm-switch-card adm-reveal" aria-labelledby="ai-state">
    <div class="adm-switch @if ($enabled) is-on @endif" aria-hidden="true">
      <svg class="i adm-switch-ico"><use href="#ai"/></svg>
    </div>

    <p id="ai-state" class="mb-0">
      <span class="adm-muted d-block small mb-1">Trạng thái hiện tại</span>
      <span class="adm-state">
        <span class="adm-dot @if ($enabled) is-on @endif" aria-hidden="true"></span>
        @if ($enabled)
          <span class="ds-badge ds-badge--ok">Đang bật</span>
        @else
          <span class="ds-badge ds-badge--warn">Đang tắt</span>
        @endif
      </span>
    </p>

    <form method="POST" action="{{ route('admin.ai.update') }}"
          @if ($enabled)
            data-confirm="Học sinh sẽ không dùng được Trợ lý AI cho tới khi bạn bật lại. Các cuộc trò chuyện cũ vẫn được giữ."
            data-confirm-title="Tắt Trợ lý AI" data-confirm-ok="Tắt Trợ lý AI" data-confirm-danger="1"
          @endif>
      @csrf
      <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">
      <button class="ds-btn {{ $enabled ? 'ds-btn--danger' : 'ds-btn--primary' }}" type="submit">{{ $enabled ? 'Tắt Trợ lý AI' : 'Bật Trợ lý AI' }}</button>
    </form>
  </section>

  <section class="adm-card adm-reveal" aria-labelledby="ai-effects">
    <div class="adm-card-head"><h2 id="ai-effects"><svg class="i" aria-hidden="true"><use href="#a-shield"/></svg>Trợ lý AI hoạt động thế nào</h2></div>
    <div class="adm-card-body">
      <ul class="adm-effects">
        <li>
          <span class="adm-eff-ico" aria-hidden="true"><svg class="i"><use href="#a-eye"/></svg></span>
          <span><b>Chỉ thấy điểm đã công bố</b><span class="adm-muted">Điểm nháp không bao giờ được đưa cho Trợ lý AI.</span></span>
        </li>
        <li>
          <span class="adm-eff-ico" aria-hidden="true"><svg class="i"><use href="#cap"/></svg></span>
          <span><b>Chỉ dành cho học sinh</b><span class="adm-muted">Phụ huynh và giáo viên không dùng trang này.</span></span>
        </li>
        <li>
          <span class="adm-eff-ico" aria-hidden="true"><svg class="i"><use href="#a-chat"/></svg></span>
          <span><b>Tắt không xóa lịch sử</b><span class="adm-muted">Bật lại là học sinh xem được các cuộc trò chuyện cũ.</span></span>
        </li>
        <li>
          <span class="adm-eff-ico" aria-hidden="true"><svg class="i"><use href="#a-file"/></svg></span>
          <span><b>Có nhật ký</b><span class="adm-muted">Mỗi lần bật hoặc tắt đều ghi lại ai đổi và lúc nào.</span></span>
        </li>
      </ul>
    </div>
  </section>
</div>
@endsection
