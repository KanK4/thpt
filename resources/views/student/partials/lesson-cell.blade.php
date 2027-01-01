<div class="tt-lesson">
  <b class="tt-subject" title="{{ $lesson->subjectName }}">{{ $lesson->subjectName }}</b>
  <span class="tt-sub">{{ $lesson->teacherName }}</span>
  @if ($lesson->roomName)
    <span class="tt-sub">{{ \App\Support\RoomName::label($lesson->roomName) }}</span>
  @endif
  @if ($lesson->statusLabel())
    <span class="ds-badge {{ $lesson->status === $cancelled ? 'ds-badge--bad' : 'ds-badge--warn' }}">{{ $lesson->statusLabel() }}</span>
  @endif
  @if ($lesson->note)
    <span class="tt-sub">{{ $lesson->note }}</span>
  @endif
</div>