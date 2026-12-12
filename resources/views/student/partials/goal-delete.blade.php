<form method="POST" action="{{ route('student.goals.destroy', [$student, $goal]) }}">
  @csrf
  @method('DELETE')
  <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" aria-label="Xóa mục tiêu {{ $name }}">Xóa</button>
</form>