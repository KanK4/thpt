@extends('layouts.student')

@section('title', 'Trợ lý AI')

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-ai.css') }}">@endpush
@php
    $limit = (int) config('ai.limits.message_max_chars');
    $suggestions = [
        'Điểm trung bình học kỳ này của mình thế nào?',
        'Môn nào mình cần ôn tập trước?',
        'Làm sao để đạt mục tiêu điểm của mình?',
        'Hôm nay mình có những tiết học nào?',
    ];
@endphp

<div class="aip">
<div class="head">
  <div>
    <h1>Trợ lý AI</h1>
    <p class="muted">Hỏi về điểm số, cách ôn tập và mục tiêu của {{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'con' : 'bạn' }}</p>
  </div>
</div>

@if (session('status'))
  <div class="ds-alert ds-alert--ok" role="status">
    <svg class="i" aria-hidden="true"><use href="#info"/></svg>
    <div><b>Đã xong</b><p>{{ session('status') }}</p></div>
  </div>
@endif

@if ($errors->any())
  <div class="ds-alert ds-alert--bad" role="alert">
    <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
    <div>
      <b>Chưa gửi được</b>
      @foreach ($errors->all() as $message)
        <p>{{ $message }}</p>
      @endforeach
    </div>
  </div>
@endif

@if (! $enabled)
  <section class="ds-card tt-empty">
    <svg class="i" aria-hidden="true"><use href="#ai"/></svg>
    <p><b>Trợ lý AI đang tắt.</b></p>
    <p class="muted">Hãy quay lại khi nhà trường bật lại tính năng này.</p>
  </section>
@else
  <div class="ai-layout">
    <section class="ds-card ai-chat" aria-labelledby="h-chat">
      <h2 id="h-chat" class="sr">{{ $conversation?->title ?? 'Cuộc trò chuyện mới' }}</h2>

      <div class="ai-body">
        @if ($messages->isEmpty())
          <div class="ai-empty">
            <span class="ai-empty-ic" aria-hidden="true"><svg class="i"><use href="#ai"/></svg></span>
            <p class="ai-empty-title">Hãy đặt câu hỏi đầu tiên cho trợ lý.</p>
            <p class="muted">Trợ lý trả lời dựa trên điểm số, mục tiêu và lịch học của {{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'con' : 'bạn' }}.</p>
            <ul class="ai-suggest" data-ai-suggest hidden aria-label="Câu hỏi gợi ý">
              @foreach ($suggestions as $text)
                <li><button class="ai-chip" type="button" data-ai-fill="{{ $text }}">{{ $text }}</button></li>
              @endforeach
            </ul>
          </div>
        @else
          <div class="ai-log" role="log" aria-label="Nội dung cuộc trò chuyện" tabindex="0" data-ai-log>
            @foreach ($messages as $item)
              @php($mine = $item->role === \App\Enums\MessageRole::User)
              <div class="ai-msg {{ $mine ? 'ai-msg--me' : 'ai-msg--ai' }}">
                @unless ($mine)
                  <span class="ai-av" aria-hidden="true"><svg class="i"><use href="#ai"/></svg></span>
                @endunless
                <div class="ai-bubble">
                  <small>{{ $item->role->label() }}</small>
                  @if ($mine)
                    <p>{{ $item->content }}</p>
                  @else
                    <div class="ai-text">{!! \App\Support\ChatFormatter::html($item->content) !!}</div>
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </div>

      <form class="ai-form" method="POST" action="{{ route('student.ai.send', $student) }}" data-ai-form>
        @csrf
        @if ($conversation)
          <input type="hidden" name="conversation_id" value="{{ $conversation->id }}">
        @endif
        <label class="sr" for="message">Câu hỏi của bạn</label>
        <div class="ai-compose">
          <textarea id="message" name="message" rows="1" @if ($limit > 0) maxlength="{{ $limit }}" @endif placeholder="Nhập câu hỏi…" required data-ai-input>{{ old('message') }}</textarea>
          <button class="ds-btn ds-btn--primary ai-send" type="submit" data-ai-send><span>Gửi</span><svg class="i" aria-hidden="true"><use href="#go"/></svg></button>
        </div>
        <div class="ai-meta">
          <span class="note" data-ai-hint hidden>Enter để gửi · Shift + Enter để xuống dòng</span>
          <span class="note" data-ai-count hidden aria-hidden="true"></span>
        </div>
        <p class="note ai-pending" data-ai-pending role="status"></p>
      </form>
    </section>

    <aside class="ai-side">
    <section class="ds-card ai-card" aria-label="Trợ lý học tập">
      <span class="ai-card-av" aria-hidden="true"><svg class="i"><use href="#ai"/></svg></span>
      <div><h2>Trợ lý học tập</h2><p class="muted">Chỉ dựa trên điểm đã công bố</p></div>
      <a class="ds-btn ds-btn--soft ai-new" href="{{ route('student.ai', $student) }}">Cuộc trò chuyện mới</a>
    </section>

    <section class="ds-card ai-history" aria-labelledby="h-history">
      <details open data-ai-history>
      <summary>
      <div class="row">
        <h2 id="h-history">Các cuộc trò chuyện</h2>
        <span class="ds-badge">{{ $conversations->count() }}</span>
      </div>
      </summary>
      @if ($conversations->isEmpty())
        <p class="muted">Bạn chưa có cuộc trò chuyện nào.</p>
      @else
        <ul class="ai-convs">
          @foreach ($conversations as $item)
            @php($active = $conversation?->id === $item->id)
            <li class="ai-conv-item">
              <a class="ai-conv{{ $active ? ' is-active' : '' }}" href="{{ route('student.ai', ['student' => $student, 'conversation' => $item->id]) }}" @if ($active) aria-current="true" @endif>
                <span class="ai-conv-title">{{ $item->title ?: 'Cuộc trò chuyện' }}</span>
                <small class="ai-conv-meta">{{ $item->created_at->format('d/m/Y H:i') }}@if ($active) · <b>Đang xem</b>@endif</small>
              </a>
              <form class="ai-conv-del" method="POST" action="{{ route('student.ai.destroy', ['student' => $student, 'conversation' => $item->id]) }}" onsubmit="return confirm('Xóa cuộc trò chuyện này? Không khôi phục lại được.');">
                @csrf
                @method('DELETE')
                @if ($conversation)
                  <input type="hidden" name="current" value="{{ $conversation->id }}">
                @endif
                <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" aria-label="Xóa cuộc trò chuyện {{ $item->title ?: '' }}">Xóa</button>
              </form>
            </li>
          @endforeach
        </ul>
        <form method="POST" action="{{ route('student.ai.destroy-all', $student) }}" onsubmit="return confirm('Xóa TẤT CẢ cuộc trò chuyện? Không khôi phục lại được.');">
          @csrf
          @method('DELETE')
          <button class="ds-btn ds-btn--danger ds-btn--sm ai-clear" type="submit">Xóa tất cả</button>
        </form>
      @endif
      </details>
    </section>
    <p class="ai-warn">Câu trả lời chỉ để tham khảo cho việc học. Việc quan trọng hãy hỏi thầy cô.</p>
    </aside>
  </div>

  @push('scripts')
    <script src="{{ asset('js/student-ai.js') }}" defer></script>
    <script src="{{ asset('js/student-ai-fx.js') }}" defer></script>
    <script src="{{ asset('js/chat-jump.js') }}" defer></script>
  @endpush
@endif
</div>
@endsection