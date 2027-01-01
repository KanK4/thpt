@extends($layout)

@section('title', 'Thông báo')

@section('content')
@php
    $plain = $layout === 'layouts.student';
@endphp

@if ($plain)
  @php
      $unreadOnly = request()->query('loc') === 'chua-doc';
      $unread = array_values(array_filter($items, fn ($item) => ! $item->isRead()));
      $read = array_values(array_filter($items, fn ($item) => $item->isRead()));
      $groups = $unreadOnly ? ['Chưa đọc' => $unread] : ['Chưa đọc' => $unread, 'Đã đọc' => $read];
      $unreadTotal = $d['notifications'];
  @endphp

  <link rel="stylesheet" href="{{ asset('css/student-pages.css') }}">
  @push('scripts')
    <script src="{{ asset('js/student-pages.js') }}" defer></script>
  @endpush
  <div class="nt">
    <div class="head">
      <div>
        <h1>Thông báo</h1>
        <p class="muted">{{ $unreadTotal }} chưa đọc · {{ count($items) }} thông báo gần đây</p>
      </div>
    </div>

    @if (session('status'))
      <p class="nt-flash" role="status"><svg class="i" aria-hidden="true"><use href="#info"/></svg>{{ session('status') }}</p>
    @endif

    @include('partials.notify-tabs')

    <div class="nt-bar">
      <div class="filters">
        <nav aria-label="Lọc thông báo">
          <a class="btn" href="{{ route('notifications.index', array_filter(['nhom' => $group])) }}" @if (! $unreadOnly) aria-current="true" @endif>Tất cả</a>
          <a class="btn" href="{{ route('notifications.index', array_filter(['nhom' => $group, 'loc' => 'chua-doc'])) }}" @if ($unreadOnly) aria-current="true" @endif>Chưa đọc</a>
        </nav>
      </div>
      @if ($unreadTotal > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
          @csrf
          <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit">Đánh dấu tất cả đã đọc</button>
        </form>
      @endif
    </div>

    <div class="nt-scroll" role="region" aria-label="Danh sách thông báo" tabindex="0">
    @if ($items === [])
      <section class="ds-card tt-empty">
        <svg class="i" aria-hidden="true"><use href="#bell"/></svg>
        <p class="muted">Chưa có thông báo nào.</p>
      </section>
    @elseif ($unreadOnly && $unread === [])
      <section class="ds-card tt-empty">
        <svg class="i" aria-hidden="true"><use href="#bell"/></svg>
        <p class="muted">Không có thông báo chưa đọc trong các tin gần đây.</p>
      </section>
    @else
      @foreach ($groups as $heading => $list)
        @continue($list === [])
        <section aria-labelledby="h-notes-{{ $loop->index }}">
          <h2 class="nt-group" id="h-notes-{{ $loop->index }}">{{ $heading }} ({{ count($list) }})</h2>
          <ul class="inbox">
            @foreach ($list as $item)
              @php
                  [$icon, $route, $action] = match ($item->type) {
                      \App\Enums\AnnouncementType::GradesPublished => ['book', 'student.scores', 'Xem điểm'],
                      \App\Enums\AnnouncementType::Homework => ['task', 'student.homework', 'Xem lịch bài tập'],
                      \App\Enums\AnnouncementType::Timetable => ['cal', 'student.timetable', 'Xem thời khóa biểu'],
                      \App\Enums\AnnouncementType::General => ['bell', null, null],
                  };
                  if ($route === null) {
                      [$icon, $route, $action] = match (true) {
                          str_starts_with($item->title, 'Giáo viên trả lời') && (auth()->user()->hasRole(\App\Enums\Role::Guardian) || auth()->user()->hasRole(\App\Enums\Role::Student)) => ['mail', 'student.messages', 'Xem tin nhắn'],
                          str_starts_with($item->title, 'Đơn xin nghỉ') => ['mail', 'student.leave', 'Xem đơn'],
                          str_starts_with($item->title, 'Con vắng') => ['check', 'student.attendance', 'Xem chuyên cần'],
                          str_starts_with($item->title, 'Đã công bố rèn luyện'), str_starts_with($item->title, 'Đã thu hồi rèn luyện'), str_starts_with($item->title, 'Đã cập nhật nhận xét') => ['trophy', 'student.results', 'Xem kết quả'],
                          str_starts_with($item->title, 'Chuyển lớp') => ['cal', 'student.timetable', 'Xem thời khóa biểu'],
                          default => [$icon, null, null],
                      };
                  }
              @endphp
              <li class="inbox-item @if (! $item->isRead()) is-unread @endif">
                <span class="tile tile--sm" aria-hidden="true"><svg class="i"><use href="#{{ $icon }}"/></svg></span>
                <div class="nt-main">
                  <div class="nt-head">
                    <h3>{{ $item->title }}</h3>
                    @isset($childFor[$item->announcementId])
                      <span class="ds-badge">Con: {{ implode(', ', array_column($childFor[$item->announcementId], 'full_name')) }}</span>
                    @endisset
                    <time datetime="{{ $item->createdAt->toIso8601String() }}">{{ $item->createdAt->format('d/m/Y H:i') }}</time>
                  </div>
                  <span class="sr">{{ $item->type->label() }}</span>
                  @if ($item->body)
                    <p>{{ $item->body }}</p>
                  @endif
                  @if ($route || ! $item->isRead())
                    <div class="nt-actions">
                      @if ($route)
                        @php $targets = $childFor[$item->announcementId] ?? [$student]; @endphp
                        @foreach ($targets as $target)
                          <a class="ds-btn ds-btn--outline ds-btn--sm" href="{{ route($route, $target) }}">{{ $action }}{{ count($targets) > 1 ? ': '.$target->full_name : '' }}<svg class="i" aria-hidden="true"><use href="#go"/></svg></a>
                        @endforeach
                      @endif
                      @if (! $item->isRead())
                        <form method="POST" action="{{ route('notifications.read', $item->announcementId) }}">
                          @csrf
                          <input type="hidden" name="nhom" value="{{ $group }}">
                          <button class="ds-btn ds-btn--soft ds-btn--sm" type="submit" aria-label="Đánh dấu đã đọc: {{ $item->title }}">Đánh dấu đã đọc</button>
                        </form>
                      @endif
                    </div>
                  @endif
                </div>
              </li>
            @endforeach
          </ul>
        </section>
      @endforeach
    @endif
    </div>
  </div>
@else
  <link rel="stylesheet" href="{{ asset('css/teacher-account.css') }}">
  @push('scripts')
    <script src="{{ asset('js/teacher-account.js') }}" defer></script>
  @endpush
  @php $unreadTotal = app(\App\Services\Announcements\AnnouncementService::class)->unreadCount(auth()->user()); @endphp

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h1 class="h4 fw-bold mb-1">Thông báo</h1>
      <p class="text-secondary small mb-0">{{ $unreadTotal }} chưa đọc · {{ count($items) }} thông báo gần đây</p>
    </div>
    @if ($unreadTotal > 0)
      <form method="POST" action="{{ route('notifications.read-all') }}">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-primary">Đánh dấu tất cả đã đọc</button>
      </form>
    @endif
  </div>

  @if (session('status'))
    <p class="alert alert-success" role="status">{{ session('status') }}</p>
  @endif
  @error('body') <p class="alert alert-danger" role="alert">{{ $message }}</p> @enderror

  @include('partials.notify-tabs')

  <section class="tch-card mb-3" aria-labelledby="h-notes">
    <h2 id="h-notes" class="h5 fw-bold">Thông báo gần đây</h2>
    @if ($items === [])
      <p class="text-secondary mb-0">Chưa có thông báo nào.</p>
    @else
      <ul class="list-unstyled mb-0">
        @foreach ($items as $item)
          <li class="ta-note @if (! $item->isRead()) is-unread @endif">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
              <span class="@if (! $item->isRead()) fw-bold @else fw-medium @endif">{{ $item->title }}</span>
              <span class="tch-meta-pill">{{ $item->isRead() ? 'Đã đọc' : 'Chưa đọc' }}</span>
            </div>
            <p class="text-secondary small mb-1">{{ $item->type->label() }} · {{ $item->createdAt->format('d/m/Y H:i') }}</p>
            @if ($item->body)
              <p class="mb-2" style="white-space: pre-line;">{{ $item->body }}</p>
            @endif
            @if (str_starts_with($item->title, 'Đơn xin nghỉ mới') && auth()->user()->hasRole(\App\Enums\Role::Teacher) && ($hr = app(\App\Services\Homeroom\HomeroomClassService::class)->classesFor(auth()->user())->first()))
              <a class="btn btn-sm btn-primary mb-2" href="{{ route('teacher.homeroom.leave', $hr) }}">Đi tới duyệt đơn</a>
            @endif
            @if ($item->type === \App\Enums\AnnouncementType::Timetable && auth()->user()->hasRole(\App\Enums\Role::Teacher))
              <a class="btn btn-sm btn-primary mb-2" href="{{ route('teacher.schedule.index') }}">Xem lịch dạy</a>
            @endif
            @php $fromStudent = str_starts_with($item->title, \App\Http\Controllers\TeacherReplyController::FROM_STUDENT); @endphp
            @if (($fromStudent || str_starts_with($item->title, \App\Http\Controllers\TeacherReplyController::FROM_GUARDIAN)) && auth()->user()->hasRole(\App\Enums\Role::Teacher))
              <details class="mb-2">
                <summary class="btn btn-sm btn-primary">{{ $fromStudent ? 'Trả lời học sinh' : 'Trả lời phụ huynh' }}</summary>
                <form method="POST" action="{{ route('teacher.messages.reply', $item->announcementId) }}" class="mt-2">
                  @csrf
                  <label class="form-label small fw-semibold" for="reply-{{ $item->announcementId }}">Nội dung trả lời</label>
                  <textarea class="form-control mb-2" id="reply-{{ $item->announcementId }}" name="body" rows="3" minlength="2" maxlength="500" required></textarea>
                  <button type="submit" class="btn btn-sm btn-primary">Gửi trả lời</button>
                </form>
              </details>
            @endif
            @if (! $item->isRead())
              <form method="POST" action="{{ route('notifications.read', $item->announcementId) }}">
                @csrf
                <input type="hidden" name="nhom" value="{{ $group }}">
                <button type="submit" class="btn btn-sm btn-outline-primary">Đánh dấu đã đọc</button>
              </form>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@endif
@endsection
