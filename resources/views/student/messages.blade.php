@extends('layouts.student')

@section('title', 'Nhắn giáo viên')

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/extras.css') }}">@endpush
<div class="head"><div>
  <h1>Nhắn giáo viên</h1>
  <p class="muted">{{ $isStudent ? 'Em có điều gì muốn chia sẻ, hãy nhắn cho giáo viên chủ nhiệm.' : 'Tin nhắn về '.$d['student']['name'].'.' }} Trường hợp khẩn cấp hãy gọi điện cho giáo viên chủ nhiệm.</p>
</div></div>

@if (session('status'))
  <p class="adm-view" role="status">{{ session('status') }}</p>
@endif

<div class="msg-grid">
  <section class="ds-card" aria-label="Soạn tin">
    @if ($teachers === [])
      <p class="muted">{{ $isStudent ? 'Lớp của em chưa có giáo viên chủ nhiệm để nhắn.' : 'Lớp của con chưa có giáo viên để nhắn.' }}</p>
    @else
      <form method="POST" action="{{ route('student.messages.store', $student) }}" class="msg-form">
        @csrf
        <label for="teacher">Gửi đến</label>
        <select id="teacher" name="teacher" required>
          @foreach ($teachers as $id => $t)
            <option value="{{ $id }}" @selected((int) old('teacher') === $id)>{{ $t['label'] }}</option>
          @endforeach
        </select>
        <label for="body">Nội dung</label>
        <textarea id="body" name="body" rows="5" minlength="5" maxlength="500" required data-count-to="msg-count">{{ old('body') }}</textarea>
        <small class="muted" id="msg-count">Tối đa 500 ký tự</small>
        @foreach ($errors->all() as $error)<p class="msg-error" role="alert">{{ $error }}</p>@endforeach
        <button type="submit" class="ds-btn ds-btn--primary">Gửi tin nhắn</button>
      </form>
    @endif
  </section>

  <section class="ds-card" aria-labelledby="h-reply">
    <h2 id="h-reply">Giáo viên trả lời</h2>
    @forelse ($replies as $reply)
      <article class="msg-item msg-reply">
        <p>{{ $reply->body }}</p>
        <small class="muted">{{ $reply->created_at->format('H:i d/m/Y') }}</small>
      </article>
    @empty
      <p class="muted">Chưa có trả lời.</p>
    @endforelse
  </section>

  <section class="ds-card" aria-labelledby="h-sent">
    <h2 id="h-sent">Tin đã gửi</h2>
    @forelse ($sent as $note)
      @php $to = $note->recipients->first(); @endphp
      <article class="msg-item">
        <div><b>{{ $to?->user?->full_name }}</b> <span class="ds-badge {{ $to?->read_at ? 'ds-badge--ok' : 'ds-badge--warn' }}">{{ $to?->read_at ? 'Đã xem' : 'Chưa xem' }}</span></div>
        <p>{{ $note->body }}</p>
        <small class="muted">{{ $note->created_at->format('H:i d/m/Y') }}</small>
      </article>
    @empty
      <p class="muted">Chưa gửi tin nào.</p>
    @endforelse
  </section>
</div>
@push('scripts')
  <script src="{{ asset('js/extras.js') }}" defer></script>
@endpush
@endsection
