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
  <div class="alert a-bad" role="alert">
    <div>
      <b>Chưa gửi được</b>
      @foreach ($errors->all() as $message)
        <p>{{ $message }}</p>
      @endforeach
    </div>
  </div>
@endif

@if (! $enabled)
  <section class="card"><p class="muted">Trợ lý AI đang tắt.</p></section>
@else
  <section class="card" aria-labelledby="h-chat">
    <h2 id="h-chat">{{ $conversation?->title ?? 'Cuộc trò chuyện mới' }}</h2>
    @if ($messages->isEmpty())
      <p class="muted">Hãy đặt câu hỏi đầu tiên cho trợ lý.</p>
    @else
      <ul class="list">
        @foreach ($messages as $item)
          <li>
            <div class="row"><b>{{ $item->role->label() }}</b></div>
            <p style="white-space:pre-line">{{ $item->content }}</p>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="card" aria-labelledby="h-form">
    <h2 id="h-form">Gửi câu hỏi</h2>
    <form method="POST" action="{{ route('student.ai.send', $student) }}">
      @csrf
      @if ($conversation)
        <input type="hidden" name="conversation_id" value="{{ $conversation->id }}">
      @endif
      <p>
        <label for="message">Câu hỏi của bạn</label><br>
        <textarea id="message" name="message" rows="3" maxlength="{{ config('ai.limits.message_max_chars') }}" required style="width:100%;max-width:560px">{{ old('message') }}</textarea>
      </p>
      <button type="submit">Gửi</button>
    </form>
    <p class="note">Trợ lý chỉ dựa trên điểm đã công bố và chỉ để tham khảo cho việc học.</p>
  </section>

  <section class="card" aria-labelledby="h-history">
    <h2 id="h-history">Các cuộc trò chuyện</h2>
    <p><a href="{{ route('student.ai', $student) }}">Cuộc trò chuyện mới</a></p>
    @if ($conversations->isEmpty())
      <p class="muted">Bạn chưa có cuộc trò chuyện nào.</p>
    @else
      <ul class="list">
        @foreach ($conversations as $item)
          <li>
            <a href="{{ route('student.ai', ['student' => $student, 'conversation' => $item->id]) }}">{{ $item->title ?: 'Cuộc trò chuyện' }}</a>
            <small>{{ $item->created_at->format('d/m/Y H:i') }}</small>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif
@endsection