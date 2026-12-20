@extends('layouts.teacher')

@section('title', 'Gửi thông báo '.$subject->name.' lớp '.$class->name)

@section('content')
@php
    $audiences = [
        'all' => ['Học sinh và phụ huynh', $counts['all']],
        'students' => ['Chỉ học sinh', $counts['students']],
        'guardians' => ['Chỉ phụ huynh', $counts['guardians']],
    ];
    $selected = old('audience', 'all');
@endphp

<div class="tch-sheet-header-card tch-sheet-compact">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <a class="tch-back-btn" href="{{ route('teacher.scores.index') }}" title="Danh sách lớp và môn">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        <span class="visually-hidden">Danh sách lớp và môn</span>
      </a>
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div class="min-w-0">
        <h1 class="h3 fw-bold mb-1">Gửi thông báo · {{ $subject->name }} · lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill"><strong>{{ $counts['students'] }}</strong> học sinh có tài khoản</span>
          <span class="tch-meta-pill"><strong>{{ $counts['guardians'] }}</strong> phụ huynh có tài khoản</span>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="hra-grid" data-fit-viewport>
  <section class="tch-card hra-card" aria-labelledby="h-compose">
    <div class="hra-head">
      <span class="hra-ico" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4 20-7z"/></svg>
      </span>
      <h2 id="h-compose" class="hra-title">Soạn thông báo</h2>
    </div>

    <form class="hra-form" method="POST" action="{{ route('teacher.subject.announce.store', $assignment) }}" data-ann-form>
      @csrf

      <div>
        <label class="form-label fw-semibold" for="an-title">Tiêu đề</label>
        <input class="form-control @error('title') is-invalid @enderror" id="an-title" name="title" type="text"
               maxlength="200" required value="{{ old('title') }}">
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>

      <div class="hra-body">
        <div class="hra-labelrow">
          <label class="form-label fw-semibold mb-0" for="an-body">Nội dung</label>
          <span class="hra-count" data-ann-count hidden aria-hidden="true"></span>
        </div>
        <textarea class="form-control @error('body') is-invalid @enderror" id="an-body" name="body" rows="6"
                  maxlength="2000" required aria-describedby="an-body-help">{{ old('body') }}</textarea>
        <div class="form-text" id="an-body-help">Tối đa 2000 ký tự. Cuối thông báo tự thêm tên giáo viên, môn và lớp.</div>
        @error('body') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
      </div>

      <fieldset>
        <legend class="form-label fw-semibold fs-6">Gửi cho</legend>
        <div class="hra-auds">
          @foreach ($audiences as $value => [$label, $number])
            <div class="hra-aud hra-aud--{{ $value }}">
              <input type="radio" name="audience" id="an-aud-{{ $value }}" value="{{ $value }}"
                     data-count="{{ $number }}"
                     @if ($selected === $value) checked @endif @disabled($number === 0)>
              <label for="an-aud-{{ $value }}">{{ $label }} ({{ $number }} tài khoản)</label>
            </div>
          @endforeach
        </div>
        @error('audience') <div class="text-danger small mt-1" role="alert">{{ $message }}</div> @enderror
      </fieldset>

      <div class="hra-actions">
        <button class="btn btn-primary" type="submit" data-ann-submit>Gửi thông báo</button>
        <span class="hra-summary" data-ann-summary role="status" aria-live="polite"></span>
      </div>
    </form>
  </section>

  <section class="tch-card hra-card" aria-labelledby="h-sent">
    <div class="hra-head">
      <span class="hra-ico hra-ico--soft" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
      </span>
      <h2 id="h-sent" class="hra-title">Đã gửi gần đây</h2>
      <span class="tch-meta-pill ms-auto">{{ $sent->count() }} tin</span>
    </div>

    @if ($sent->isEmpty())
      <div class="hra-empty-box">
        <span class="hra-ico hra-ico--soft hra-ico--lg" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M4 4h16v12H5.2L4 17.2V4z"/><path d="M8 9h8M8 12h5"/></svg>
        </span>
        <p class="mb-0 text-secondary">Chưa gửi thông báo nào cho lớp này ở môn {{ $subject->name }}.</p>
      </div>
    @else
      <div class="hra-scroll" role="region" aria-label="Danh sách thông báo đã gửi" tabindex="0">
        <ul class="hra-list">
          @foreach ($sent as $item)
            @php $pct = $item->recipients_count > 0 ? (int) round($item->read_count / $item->recipients_count * 100) : 0; @endphp
            <li class="hra-item" style="--i: {{ min($loop->index, 10) }}">
              <p class="hra-item-title">{{ $item->title }}</p>
              <p class="hra-item-meta">
                <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('d/m/Y H:i') }}</time>
                · {{ $item->read_count }}/{{ $item->recipients_count }} đã đọc
              </p>
              <span class="hra-bar" aria-hidden="true"><span style="width: {{ $pct }}%"></span></span>
            </li>
          @endforeach
        </ul>
      </div>
    @endif
  </section>
</div>

<script src="{{ asset('js/teacher-announce.js') }}" defer></script>
@endsection
