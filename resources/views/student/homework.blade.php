@extends('layouts.student')

@section('title', 'Bài tập')

@section('content')
@php
    $overdue = $homework['overdue'];
    $upcoming = $homework['upcoming'];
    $items = array_merge(
        array_map(fn ($item) => ['item' => $item, 'late' => true], $overdue),
        array_map(fn ($item) => ['item' => $item, 'late' => false], $upcoming),
    );
@endphp

<div class="head">
  <div>
    <h1>Bài tập</h1>
    <p class="muted">Bài tập của lớp {{ $d['student']['class'] ?: 'của bạn' }}</p>
  </div>
</div>

<section class="ds-card" aria-labelledby="h-hw">
  <h2 id="h-hw">Danh sách bài tập</h2>

  @if ($items !== [])
    <ul class="list">
      @foreach ($items as $entry)
        @php($item = $entry['item'])
        <li>
          <div class="row">
            <b>{{ $item->title }}</b>
            <div class="badges">
              @if ($entry['late'])
                <span class="ds-badge ds-badge--bad"><svg class="i" aria-hidden="true"><use href="#warn"/></svg>Đã quá hạn</span>
              @endif
              <span class="ds-badge">Hạn {{ $item->dueAt->format('d/m/Y H:i') }}</span>
              @if (! $entry['late'] && $item->completed)
                <span class="ds-badge ds-badge--ok">Đã hoàn thành</span>
              @endif
            </div>
          </div>
          <small>{{ $item->subjectName }} · {{ $item->teacherName }}</small>
          @if ($item->description)
            <small>{{ $item->description }}</small>
          @endif
        </li>
      @endforeach
    </ul>
  @endif

  @if ($upcoming === [])
    <p class="muted">Hiện không có bài tập nào sắp đến hạn.</p>
  @endif
  @if ($overdue === [])
    <p class="muted">Bạn không có bài tập nào quá hạn chưa hoàn thành.</p>
  @endif
</section>
@endsection