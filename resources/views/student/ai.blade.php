@extends('layouts.student')

@section('title', 'Trợ lý AI')

@section('content')
<div class="head">
  <div>
    <h1>Trợ lý AI</h1>
    <p class="muted">Hỏi về điểm số, cách ôn tập và mục tiêu của bạn</p>
  </div>
</div>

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
  <section class="ds-card"><p class="muted">Trợ lý AI đang tắt.</p></section>
@else
  <div class="split split--chat">
    <section class="ds-card" aria-labelledby="h-chat">
      <h2 id="h-chat">{{ $conversation?->title ?? 'Cuộc trò chuyện mới' }}</h2>
      @if ($messages->isEmpty())
        <p class="muted">Hãy đặt câu hỏi đầu tiên cho trợ lý.</p>
      @else
        <div class="chat" role="log" aria-label="Nội dung cuộc trò chuyện">
          @foreach ($messages as $item)
            @php($mine = $item->role === \App\Enums\MessageRole::User)
            <div class="msg {{ $mine ? 'msg--me' : 'msg--ai' }}">
              <small>{{ $item->role->label() }}</small>
              <p>{{ $item->content }}</p>
            </div>
          @endforeach
        </div>
      @endif

      <form class="chat-form" method="POST" action="{{ route('student.ai.send', $student) }}">
        @csrf
        @if ($conversation)
          <input type="hidden" name="conversation_id" value="{{ $conversation->id }}">
        @endif
        <div class="field">
          <label for="message">Câu hỏi của bạn</label>
          <textarea id="message" name="message" rows="3" maxlength="{{ config('ai.limits.message_max_chars') }}" required>{{ old('message') }}</textarea>
        </div>
        <button class="ds-btn ds-btn--primary" type="submit">Gửi</button>
      </form>
      <p class="note">Trợ lý chỉ dựa trên điểm đã công bố và chỉ để tham khảo cho việc học.</p>
    </section>

    <section class="ds-card" aria-labelledby="h-history">
      <h2 id="h-history">Các cuộc trò chuyện</h2>
      <p><a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('student.ai', $student) }}">Cuộc trò chuyện mới</a></p>
      @if ($conversations->isEmpty())
        <p class="muted">Bạn chưa có cuộc trò chuyện nào.</p>
      @else
        <ul class="list">
          @foreach ($conversations as $item)
            <li>
              <a href="{{ route('student.ai', ['student' => $student, 'conversation' => $item->id]) }}" @if ($conversation?->id === $item->id) aria-current="true" @endif>{{ $item->title ?: 'Cuộc trò chuyện' }}</a>
              <small>{{ $item->created_at->format('d/m/Y H:i') }}</small>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
@endif
@endsection