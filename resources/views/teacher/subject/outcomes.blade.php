@extends('layouts.teacher')
@section('title', 'Đạt / Chưa đạt '.$assignment->subject->name.' lớp '.$assignment->schoolClass->name)

@section('content')
@php $editable = ! $semester->isLocked(); $published = $results->filter(fn ($r) => $r->status->value === 'published')->count(); @endphp
<link rel="stylesheet" href="{{ asset('css/outcomes.css') }}">

<a href="{{ route('teacher.scores.index') }}">&larr; Danh sách lớp và môn</a>
<h1 class="h4 fw-bold mt-2 mb-1">Kết quả môn {{ $assignment->subject->name }} · lớp {{ $assignment->schoolClass->name }}</h1>
<p class="text-secondary small">Đã nhập {{ $results->count() }}/{{ count($rows) }} · đã công bố {{ $published }}@unless($editable) · học kỳ đã khóa @endunless</p>
<nav class="nav nav-pills gap-1 mb-3" aria-label="Chọn học kỳ">
  @foreach ($semesters as $item)
    <a class="nav-link @if($item->id === $semester->id) active @endif" href="{{ route('teacher.subject.outcomes', ['assignment' => $assignment, 'semester' => $item->id]) }}">Học kỳ {{ $item->number }}</a>
  @endforeach
</nav>

<form method="POST" action="{{ route('teacher.subject.outcomes.store', $assignment) }}" class="tch-card oc">
  @csrf
  <input type="hidden" name="semester" value="{{ $semester->id }}">
  @if ($editable)
    <button type="button" class="btn btn-sm btn-outline-primary mb-2" data-oc-all>Chọn "Đạt" cho ô còn trống</button>
  @endif
  <ol class="oc-list">
    @foreach ($rows as $row)
      @php $s = $row['student']; $r = $results->get($s->id); $locked = ! $editable || $r?->status->value === 'published'; @endphp
      <li>
        <span class="oc-name">{{ $s->full_name }}<small>{{ $s->student_code }} · {{ $r ? ($r->status->value === 'published' ? 'Đã công bố' : 'Nháp') : 'Chưa nhập' }}</small></span>
        <fieldset class="oc-pick" @disabled($locked)>
          <legend class="visually-hidden">{{ $s->full_name }}</legend>
          @foreach (['pass' => 'Đạt', 'fail' => 'Chưa đạt', '' => 'Trống'] as $value => $label)
            <label class="oc-{{ $value ?: 'none' }}"><input type="radio" name="items[{{ $s->id }}]" value="{{ $value }}" @checked(($r?->result->value ?? '') === $value)><span>{{ $label }}</span></label>
          @endforeach
        </fieldset>
      </li>
    @endforeach
  </ol>
  @if ($editable)
    <div class="oc-actions">
      <button class="btn btn-outline-primary" name="action" value="save">Lưu nháp</button>
      <button class="btn btn-primary" name="action" value="publish">Lưu và công bố</button>
      @if ($published) <button class="btn btn-outline-danger" name="action" value="unpublish">Thu hồi công bố</button> @endif
    </div>
  @endif
</form>
<script>
document.querySelector('[data-oc-all]')?.addEventListener('click', () => {
  document.querySelectorAll('.oc-pick:not(:disabled)').forEach(f => {
    if (f.querySelector('input[value=""]').checked) f.querySelector('input[value="pass"]').checked = true;
  });
});
</script>
@endsection
