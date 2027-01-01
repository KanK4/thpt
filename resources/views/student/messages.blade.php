@extends('layouts.student')

@section('title', 'Nhắn giáo viên')

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/messages.css') }}">@endpush
@php
    // Gộp tin đã gửi và tin trả lời thành một cuộc trò chuyện, cũ ở trên, mới ở dưới.
    $thread = $sent->map(fn ($n) => ['mine' => true, 'note' => $n])
        ->concat($replies->map(fn ($n) => ['mine' => false, 'note' => $n]))
        ->sortBy(fn ($m) => [$m['note']->created_at->getTimestamp(), $m['note']->id])
        ->values();
    $gv = app(\App\Services\Students\HomeroomContactService::class)->for($student);
    $day = null;
@endphp

<div class="cv">
  <div class="head"><div>
    <h1>Nhắn giáo viên</h1>
    <p class="muted">{{ $isStudent ? 'Em có thể nhắn giáo viên chủ nhiệm hoặc giáo viên bộ môn.' : 'Tin nhắn về '.$d['student']['name'].'.' }}</p>
  </div></div>

  @if (session('status'))
    <p class="cv-flash" role="status">{{ session('status') }}</p>
  @endif

  <div class="cv-grid">
    <section class="ds-card cv-chat" aria-label="Cuộc trò chuyện">
      <div class="cv-log" role="log" tabindex="0" aria-label="Tin đã gửi và trả lời">
        @forelse ($thread as $m)
          @php
              $note = $m['note'];
              $to = $m['mine'] ? $note->recipients->first() : null;
              // Nội dung lưu kèm dòng "— Tên người gửi" ở cuối.
              $parts = preg_split('/\n— (?=[^\n]*$)/u', (string) $note->body);
          @endphp
          @if ($day !== $note->created_at->format('d/m/Y'))
            <p class="cv-day"><span>{{ $day = $note->created_at->format('d/m/Y') }}</span></p>
          @endif
          <article class="cv-msg {{ $m['mine'] ? 'cv-msg--me' : 'cv-msg--gv' }}">
            <b class="cv-name">{{ $m['mine'] ? 'Gửi '.$to?->user?->full_name : ($parts[1] ?? 'Giáo viên') }}</b>
            <p class="cv-text">{{ $parts[0] }}</p>
            <small>
              <time datetime="{{ $note->created_at->toIso8601String() }}">{{ $note->created_at->format('H:i') }}</time>
              @if ($m['mine'])<span class="cv-seen {{ $to?->read_at ? 'is-seen' : '' }}">{{ $to?->read_at ? 'Đã xem' : 'Chưa xem' }}</span>@endif
            </small>
          </article>
        @empty
          <div class="cv-empty">
            <svg class="i" aria-hidden="true"><use href="#mail"/></svg>
            <p>Chưa có tin nhắn nào. Viết lời nhắn đầu tiên ở ô bên dưới.</p>
          </div>
        @endforelse
      </div>

      @if ($teachers === [])
        <p class="muted cv-none">{{ $isStudent ? 'Lớp của em chưa có giáo viên để nhắn.' : 'Lớp của con chưa có giáo viên để nhắn.' }}</p>
      @else
        <button type="button" class="cv-open" aria-expanded="false" aria-controls="cv-form" hidden>
          <span>Viết tin nhắn…</span><b aria-hidden="true">Soạn</b>
        </button>
        <form method="POST" action="{{ route('student.messages.store', $student) }}" class="cv-form" id="cv-form" @if ($errors->any()) data-open @endif>
          @csrf
          <div class="cv-to">
            <label for="teacher">Gửi đến</label>
            <select id="teacher" name="teacher" required>
              @foreach ($teachers as $id => $t)
                <option value="{{ $id }}" @selected((int) old('teacher') === $id)>{{ $t['label'] }}</option>
              @endforeach
            </select>
            <button type="button" class="cv-close" hidden>Thu gọn</button>
          </div>
          <small class="muted">Xin nghỉ hoặc việc của lớp: nhắn chủ nhiệm. Hỏi bài, hỏi điểm: nhắn giáo viên bộ môn.</small>
          <div class="cv-quick" hidden>
            @foreach ($isStudent
                ? ['Xin nghỉ' => 'Thưa thầy/cô, em xin phép nghỉ học ngày … vì …', 'Hỏi bài' => 'Thưa thầy/cô, em chưa hiểu phần …, thầy/cô giải thích giúp em ạ.', 'Hỏi điểm' => 'Thưa thầy/cô, em muốn hỏi về điểm môn …']
                : ['Xin nghỉ' => 'Thưa thầy/cô, gia đình xin phép cho cháu nghỉ học ngày … vì …', 'Hỏi tình hình học' => 'Thưa thầy/cô, gia đình muốn hỏi tình hình học tập của cháu gần đây.', 'Xin gặp' => 'Thưa thầy/cô, gia đình muốn xin lịch gặp để trao đổi về cháu.'] as $label => $text)
              <button type="button" data-quick="{{ $text }}">{{ $label }}</button>
            @endforeach
          </div>
          <label class="sr" for="body">Nội dung</label>
          <textarea id="body" name="body" rows="2" minlength="5" maxlength="500" required placeholder="Viết tin nhắn…" data-count-to="msg-count">{{ old('body') }}</textarea>
          @foreach ($errors->all() as $error)<p class="cv-error" role="alert">{{ $error }}</p>@endforeach
          <div class="cv-send">
            <small class="muted" id="msg-count">Tối đa 500 ký tự</small>
            <button type="submit" class="ds-btn ds-btn--primary">Gửi tin nhắn</button>
          </div>
        </form>
      @endif
    </section>

    <aside class="cv-side">
      @if ($gv && $gv['name'])
        <section class="ds-card cv-teacher" aria-label="Giáo viên chủ nhiệm">
          <span class="cv-av" aria-hidden="true">{{ mb_strtoupper(mb_substr(\Illuminate\Support\Str::afterLast($gv['name'], ' '), 0, 1)) }}</span>
          <div>
            <h2>{{ $gv['name'] }}</h2>
            <p class="muted">Chủ nhiệm lớp {{ $gv['class'] }}<br>{{ $gv['phone'] ?? 'Chưa có số điện thoại' }}</p>
          </div>
          @if ($gv['phone'])<a class="ds-btn ds-btn--outline ds-btn--sm" href="tel:{{ $gv['tel'] }}">Gọi điện</a>@endif
        </section>
      @endif
      <p class="cv-urgent">Trường hợp khẩn cấp hãy gọi điện cho giáo viên chủ nhiệm.</p>
    </aside>
  </div>
</div>
@push('scripts')
  <script src="{{ asset('js/extras.js') }}" defer></script>
  <script src="{{ asset('js/messages.js') }}" defer></script>
  <script src="{{ asset('js/chat-jump.js') }}" defer></script>
@endpush
@endsection
