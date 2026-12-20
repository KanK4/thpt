@extends('layouts.teacher')

@section('title', 'Báo lịch cho lớp')

@section('content')
@php
    $upcomingCount = $homeworks->filter(fn ($item) => ! $item->due_at->lt(today()))->count();
    $pastCount = $homeworks->count() - $upcomingCount;
    $kindIcon = [
        'homework' => '<path d="M4 4.5A2.5 2.5 0 0 1 6.5 2H20v15H6.5A2.5 2.5 0 0 0 4 19.5v-15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
        'test' => '<path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/>',
        'other' => '<path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7L12 3z"/>',
    ];
@endphp

<div class="tch-hero-banner tch-hero-compact">
  <div>
    <h1 class="tch-hero-title">Báo lịch cho lớp</h1>
    <p class="tch-hero-desc">
      Báo bài tập về nhà, kiểm tra hoặc việc khác. Khi gửi, học sinh và phụ huynh của lớp nhận thông báo.
      Sửa hoặc xóa mục đã gửi thì không gửi lại thông báo.
    </p>
  </div>
</div>

@if ($assignments->isEmpty())
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Bạn chưa có phân công dạy nào trong năm học hiện tại.</p>
  </div>
@else
  <section class="tch-card tch-hw-card mb-3" aria-labelledby="hw-new-title">
    <div class="tch-hw-cardhead">
      <span class="tch-hw-icon" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M12 5v14M5 12h14"/></svg>
      </span>
      <div>
        <h2 class="tch-hw-title" id="hw-new-title">Báo lịch mới</h2>
        <p class="tch-hw-sub">Chọn lớp và môn, ngày, rồi gõ nội dung cần báo.</p>
      </div>
    </div>
    <form method="POST" action="{{ route('teacher.homework.store') }}" data-hw-form>
      @csrf
      @include('teacher.homework.partials.fields', ['homework' => null, 'periods' => $periods, 'assignments' => $assignments])

      <div class="tch-hw-actions">
        <button class="btn btn-primary" type="submit" data-hw-submit>Gửi báo lịch</button>
        <span class="tch-hw-hint" data-hw-status role="status"></span>
      </div>
    </form>
  </section>
@endif

<section class="tch-card tch-card-flush tch-hw-list" aria-labelledby="hw-list-title">
  <div class="tch-card-header">
    <h2 class="tch-card-header-title" id="hw-list-title">Các mục bạn đã gửi</h2>
    <span class="tch-meta-pill">{{ $homeworks->count() }} mục</span>
  </div>

  @if ($homeworks->isEmpty())
    <div class="tch-hw-empty">
      <span class="tch-hw-icon tch-hw-icon--lg" aria-hidden="true">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
      </span>
      <p class="fw-semibold mb-1">Bạn chưa gửi báo lịch nào</p>
      <p class="text-secondary mb-0">Các mục bạn báo cho lớp sẽ hiện ở đây.</p>
    </div>
  @else
    <div class="tch-hw-toolbar" data-hw-toolbar hidden>
      <label class="tch-assign-search">
        <span class="visually-hidden">Tìm theo nội dung, lớp hoặc môn</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input class="tch-assign-input" type="search" placeholder="Tìm nội dung, lớp hoặc môn" data-hw-search autocomplete="off">
      </label>
      <div class="tch-assign-chips" role="group" aria-label="Lọc theo thời gian" data-hw-chips></div>
      <span class="tch-assign-count" data-hw-count role="status" aria-live="polite">{{ $homeworks->count() }}/{{ $homeworks->count() }} mục</span>
    </div>

    <div class="tch-assign-wrap" data-hw-wrap>
      <div class="table-responsive tch-hw-scroll" data-hw-scroll role="region" aria-label="Danh sách báo lịch đã gửi, cuộn để xem thêm" tabindex="0">
        <table class="table align-middle mb-0 tch-assignment-table tch-hw-table">
          <caption class="visually-hidden">Danh sách báo lịch đã gửi: {{ $upcomingCount }} mục từ hôm nay trở đi, {{ $pastCount }} mục đã qua</caption>
          <thead>
            <tr>
              <th scope="col">Ngày</th>
              <th scope="col">Loại</th>
              <th scope="col">Lớp · Môn</th>
              <th scope="col">Nội dung</th>
              <th scope="col" class="text-end"><span class="visually-hidden">Thao tác</span></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($homeworks as $item)
              @php
                  $past = $item->due_at->lt(today());
                  $isToday = $item->due_at->isToday();
                  $state = $past ? 'past' : 'upcoming';
                  $what = $item->kind->label().' ngày '.$item->due_at->format('d/m/Y').' lớp '.$item->schoolClass->name.' môn '.$item->subject->name;
                  $search = mb_strtolower($item->title.' '.$item->description.' '.$item->schoolClass->name.' '.$item->subject->name.' '.$item->kind->label());
              @endphp
              <tr class="{{ $past ? 'is-past' : '' }}" style="--i: {{ min($loop->index, 12) }}" data-state="{{ $state }}" data-search="{{ $search }}">
                <th scope="row">
                  <span class="tch-hw-date">{{ $item->due_at->format('d/m/Y') }}</span>
                  <span class="tch-hw-datemeta">
                    @if ($item->period)
                      <span class="tch-hw-period">Tiết {{ $item->period->number }}</span>
                    @endif
                    @if ($past)
                      <span class="ds-badge ds-badge--warn">Đã qua</span>
                    @elseif ($isToday)
                      <span class="ds-badge ds-badge--ok">Hôm nay</span>
                    @else
                      <span class="ds-badge">Sắp tới</span>
                    @endif
                  </span>
                </th>
                <td>
                  <span class="ds-badge tch-hw-kind">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $kindIcon[$item->kind->value] ?? $kindIcon['other'] !!}</svg>
                    {{ $item->kind->label() }}
                  </span>
                </td>
                <td><span class="tch-hw-class">{{ $item->schoolClass->name }} · {{ $item->subject->name }}</span></td>
                <td class="tch-hw-content">
                  <span class="tch-hw-clamp tch-hw-clamp--title" title="{{ $item->title }}">{{ $item->title }}</span>
                  @if ($item->description)
                    <span class="tch-hw-clamp tch-hw-clamp--desc" title="{{ $item->description }}">{{ $item->description }}</span>
                  @endif
                </td>
                <td class="text-end">
                  <div class="tch-hw-rowact">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.homework.edit', $item) }}" aria-label="Sửa {{ $what }}">Sửa</a>
                    <form method="POST" action="{{ route('teacher.homework.destroy', $item) }}" onsubmit="return confirm('Xóa báo lịch này? Học sinh sẽ không còn thấy mục này.');">
                      @csrf
                      @method('DELETE')
                      <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Xóa {{ $what }}">Xóa</button>
                    </form>
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="tch-assign-empty text-secondary" data-hw-empty hidden>Không có mục nào khớp bộ lọc.</p>
    </div>
  @endif
</section>

<script src="{{ asset('js/teacher-date-picker.js') }}" defer></script>
<script src="{{ asset('js/teacher-homework.js') }}" defer></script>
@endsection
