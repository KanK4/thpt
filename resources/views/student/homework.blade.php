@extends('layouts.student')

@section('title', 'Bài tập')

@section('content')
<div class="head">
  <div>
    <h1>Bài tập</h1>
    <p class="muted">Bài tập của lớp {{ $d['student']['class'] ?: 'của bạn' }}</p>
  </div>
</div>

<div class="grid">
  <section class="card" aria-labelledby="h-upcoming">
    <h2 id="h-upcoming">Sắp đến hạn</h2>
    @if ($homework['upcoming'] === [])
      <p class="muted">Hiện không có bài tập nào sắp đến hạn.</p>
    @else
      <ul class="list">
        @foreach ($homework['upcoming'] as $item)
          <li>
            <div class="row">
              <b>{{ $item->title }}</b>
              <span class="chip">Hạn {{ $item->dueAt->format('d/m/Y H:i') }}</span>
            </div>
            <small>
              {{ $item->subjectName }} · {{ $item->teacherName }}
              @if ($item->completed) · <b>Đã hoàn thành</b>@endif
            </small>
            @if ($item->description)
              <small>{{ $item->description }}</small>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section class="card" aria-labelledby="h-overdue">
    <h2 id="h-overdue">Đã quá hạn</h2>
    @if ($homework['overdue'] === [])
      <p class="muted">Bạn không có bài tập nào quá hạn chưa hoàn thành.</p>
    @else
      <ul class="list">
        @foreach ($homework['overdue'] as $item)
          <li>
            <div class="row">
              <b>{{ $item->title }}</b>
              <span class="chip">Hạn {{ $item->dueAt->format('d/m/Y H:i') }}</span>
            </div>
            <small>{{ $item->subjectName }} · {{ $item->teacherName }} · <b>Đã quá hạn</b></small>
            @if ($item->description)
              <small>{{ $item->description }}</small>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </section>
</div>
@endsection