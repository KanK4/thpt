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

<div class="tch-sheet-header-card">
  <div class="tch-sheet-top-bar">
    <a class="tch-back-link" href="{{ route('teacher.scores.index') }}">&larr; Danh sách lớp và môn</a>
  </div>

  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">Gửi thông báo · {{ $subject->name }} · lớp {{ $class->name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill"><strong>{{ $counts['students'] }}</strong> học sinh có tài khoản</span>
          <span class="tch-meta-pill"><strong>{{ $counts['guardians'] }}</strong> phụ huynh có tài khoản</span>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mt-0">
  <div class="col-lg-7">
    <section class="tch-card h-100" aria-labelledby="h-compose">
      <h2 id="h-compose" class="h5 fw-bold mb-3">Soạn thông báo</h2>

      <form method="POST" action="{{ route('teacher.subject.announce.store', $assignment) }}">
        @csrf

        <div class="mb-3">
          <label class="form-label fw-semibold" for="an-title">Tiêu đề</label>
          <input class="form-control @error('title') is-invalid @enderror" id="an-title" name="title" type="text"
                 maxlength="200" required value="{{ old('title') }}">
          @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold" for="an-body">Nội dung</label>
          <textarea class="form-control @error('body') is-invalid @enderror" id="an-body" name="body" rows="6"
                    maxlength="2000" required aria-describedby="an-body-help">{{ old('body') }}</textarea>
          <div class="form-text" id="an-body-help">Tối đa 2000 ký tự. Cuối thông báo tự thêm tên giáo viên, môn và lớp.</div>
          @error('body') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
        </div>

        <fieldset class="mb-3">
          <legend class="form-label fw-semibold fs-6">Gửi cho</legend>
          @foreach ($audiences as $value => [$label, $number])
            <div class="form-check">
              <input class="form-check-input" type="radio" name="audience" id="an-aud-{{ $value }}" value="{{ $value }}"
                     @if ($selected === $value) checked @endif @disabled($number === 0)>
              <label class="form-check-label" for="an-aud-{{ $value }}">{{ $label }} ({{ $number }} tài khoản)</label>
            </div>
          @endforeach
          @error('audience') <div class="text-danger small mt-1" role="alert">{{ $message }}</div> @enderror
        </fieldset>

        <button class="btn btn-primary" type="submit">Gửi thông báo</button>
      </form>
    </section>
  </div>

  <div class="col-lg-5">
    <section class="tch-card h-100" aria-labelledby="h-sent">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 id="h-sent" class="h5 fw-bold mb-0">Đã gửi gần đây</h2>
        <span class="tch-meta-pill">{{ $sent->count() }} tin</span>
      </div>

      @if ($sent->isEmpty())
        <p class="text-secondary mb-0">Chưa gửi thông báo nào cho lớp này ở môn {{ $subject->name }}.</p>
      @else
        <div role="region" aria-label="Danh sách thông báo đã gửi" tabindex="0" style="max-height: 28rem; overflow: auto;">
          <ul class="list-unstyled mb-0">
            @foreach ($sent as $item)
              <li class="border-top py-3">
                <p class="fw-semibold mb-1">{{ $item->title }}</p>
                <p class="small text-secondary mb-0">
                  <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('d/m/Y H:i') }}</time>
                  · {{ $item->read_count }}/{{ $item->recipients_count }} đã đọc
                </p>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    </section>
  </div>
</div>
@endsection
