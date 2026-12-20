@extends('layouts.admin')

@use('App\Services\Announcements\AdminAnnouncementService', 'Svc')

@section('title', 'Gửi thông báo')

@section('content')
@php
    $audience = old('audience', Svc::ALL);
    $cards = [
        [Svc::ALL, 'Cả trường', 'Giáo viên, học sinh và phụ huynh', 'a-grid'],
        [Svc::TEACHERS, 'Giáo viên', 'Toàn bộ giáo viên', 'cap'],
        [Svc::STUDENTS, 'Học sinh', 'Toàn bộ học sinh đang học', 'a-users'],
        [Svc::PARENTS, 'Phụ huynh', 'Toàn bộ phụ huynh', 'a-chat'],
        [Svc::CLASS_ALL, 'Theo lớp', 'Chọn một lớp rồi chọn ai trong lớp nhận', 'a-sem'],
    ];
    $classAudience = in_array($audience, Svc::CLASS_AUDIENCES, true);
    $classSub = $classAudience ? $audience : Svc::CLASS_ALL;
    $pickedCard = $classAudience ? Svc::CLASS_ALL : $audience;
@endphp

<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-bell"/></svg></span>
    <div>
      <h1>Gửi thông báo</h1>
      <p>Gửi tới cả trường, riêng giáo viên, học sinh, phụ huynh hoặc theo từng lớp. Người nhận thấy ở chuông thông báo và trang Thông báo của mình.</p>
    </div>
  </div>
</div>

<div class="adm-compose">
  <form method="POST" action="{{ route('admin.announcements.store') }}" class="adm-card adm-reveal" id="adm-compose"
        data-counts='@json($counts)' data-classes='@json($classes->mapWithKeys(fn ($c) => [$c->id => $c->name]))'
        data-confirm="Gửi thông báo?" data-confirm-title="Gửi thông báo" data-confirm-ok="Gửi ngay">
    @csrf
    <div class="adm-card-head"><h2>1. Chọn người nhận</h2><span class="adm-recip" id="adm-recip" aria-live="polite"></span></div>
    <div class="adm-card-body">
      <fieldset class="adm-aud">
        <legend class="visually-hidden">Nhóm nhận thông báo</legend>
        @foreach ($cards as [$value, $label, $hint, $icon])
          <label class="adm-aud-card">
            <input type="radio" name="aud_main" value="{{ $value }}" @checked($pickedCard === $value) data-aud-main>
            <span class="adm-aud-body">
              <span class="adm-aud-ico" aria-hidden="true"><svg class="i"><use href="#{{ $icon }}"/></svg></span>
              <b>{{ $label }}</b>
              <small>{{ $hint }}</small>
              <em data-aud-count="{{ $value }}"></em>
            </span>
          </label>
        @endforeach
      </fieldset>

      <input type="hidden" name="audience" id="adm-audience" value="{{ $audience }}">

      <div class="adm-classpick" id="adm-classpick" @if (! $classAudience) hidden @endif>
        <div class="row g-3">
          <div class="col-md-5">
            <label class="ds-label" for="class_id">Lớp</label>
            <select class="form-select @error('class_id') is-invalid @enderror" id="class_id" name="class_id">
              <option value="">— Chọn lớp —</option>
              @foreach ($classes as $class)
                <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>{{ $class->name }}</option>
              @endforeach
            </select>
            @error('class_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-7">
            <span class="ds-label" id="sub-label">Ai trong lớp nhận</span>
            <div class="adm-chips" role="radiogroup" aria-labelledby="sub-label">
              @foreach ([Svc::CLASS_ALL => 'Tất cả', Svc::CLASS_STUDENTS => 'Học sinh', Svc::CLASS_PARENTS => 'Phụ huynh', Svc::CLASS_TEACHERS => 'Giáo viên'] as $value => $label)
                <button type="button" class="adm-chip" role="radio" data-aud-sub="{{ $value }}" aria-pressed="{{ $classSub === $value ? 'true' : 'false' }}" aria-checked="{{ $classSub === $value ? 'true' : 'false' }}">{{ $label }}</button>
              @endforeach
            </div>
          </div>
        </div>
      </div>
      @error('audience')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    </div>

    <div class="adm-card-head"><h2>2. Soạn nội dung</h2></div>
    <div class="adm-card-body">
      <div class="mb-3">
        <label class="ds-label" for="title">Tiêu đề</label>
        <div class="adm-reason"><input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title') }}" maxlength="200" required autocomplete="off" placeholder="Ví dụ: Lịch họp phụ huynh đầu học kỳ"><span class="adm-reason-count"></span></div>
        @error('title')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
      </div>
      <div class="mb-3">
        <label class="ds-label" for="body">Nội dung</label>
        <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="6" maxlength="2000" required placeholder="Nhập nội dung thông báo…">{{ old('body') }}</textarea>
        <div class="adm-count" id="adm-body-count" aria-live="off">0/2000</div>
        @error('body')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
      </div>
      <button class="ds-btn ds-btn--primary" type="submit"><svg class="i" aria-hidden="true" style="width:18px;height:18px"><use href="#a-bell"/></svg>Gửi thông báo</button>
    </div>
  </form>

  <aside class="adm-preview adm-reveal" aria-label="Xem trước thông báo">
    <p class="adm-nav-title" style="margin-top:0">Xem trước</p>
    <div class="adm-pv-card">
      <span class="ds-badge">Thông báo chung</span>
      <h3 id="pv-title">Tiêu đề thông báo</h3>
      <p id="pv-body">Nội dung sẽ hiện ở đây khi bạn soạn.</p>
      <small id="pv-to"></small>
    </div>
  </aside>
</div>

<section class="adm-card adm-reveal mt-3" aria-labelledby="sent-h">
  <div class="adm-card-head"><h2 id="sent-h">Đã gửi gần đây</h2></div>
  @if ($sent === [])
    <p class="adm-empty">Chưa gửi thông báo nào.</p>
  @else
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <caption class="visually-hidden">Các thông báo quản trị đã gửi</caption>
        <thead><tr><th scope="col">Thời gian</th><th scope="col">Tiêu đề</th><th scope="col">Gửi tới</th><th scope="col">Người nhận</th><th scope="col">Đã đọc</th></tr></thead>
        <tbody>
          @foreach ($sent as $row)
            @php $a = $row['announcement']; $pct = $a->recipients_count > 0 ? round($a->read_count * 100 / $a->recipients_count) : 0; @endphp
            <tr>
              <td data-label="Thời gian">{{ $a->created_at?->format('H:i d/m/Y') }}</td>
              <td data-label="Tiêu đề"><strong>{{ $a->title }}</strong></td>
              <td data-label="Gửi tới">{{ Svc::audienceLabel($row['audience']) }}@if ($a->schoolClass) · {{ $a->schoolClass->name }}@endif</td>
              <td data-label="Người nhận">{{ number_format($a->recipients_count, 0, ',', '.') }}</td>
              <td data-label="Đã đọc">
                <div class="adm-readbar"><span style="width:{{ $pct }}%"></span></div>
                <small class="adm-muted">{{ $a->read_count }}/{{ $a->recipients_count }} ({{ $pct }}%)</small>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>
@endsection
