@php
    $att = $d['attendance'];
@endphp
<section class="ds-card full" aria-labelledby="h-attendance">
  <div class="row">
    <div>
      <h2 id="h-attendance">Chuyên cần</h2>
      <p class="muted">Do giáo viên điểm danh @if ($att['semester_label']) · {{ $att['semester_label'] }}@endif</p>
    </div>
    <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('student.attendance', array_filter(['student' => $student, 'semester' => $d['semester']['id'] ?? null])) }}">Xem tất cả<svg class="i" aria-hidden="true"><use href="#go"/></svg></a>
  </div>
  @if ($att['semester_label'] === null)
    <p class="muted">Chưa có dữ liệu</p>
  @elseif (! $att['has_any'])
    <p class="muted">Học kỳ này chưa ghi nhận buổi nghỉ hoặc đi muộn nào.</p>
  @else
    <ul class="list">
      <li>
        <div class="row"><b>Điểm danh theo ngày (giáo viên chủ nhiệm)</b></div>
        <small>Vắng cả ngày: {{ $att['days']['absent'] }} buổi (có phép {{ $att['days']['excused'] }}, không phép {{ $att['days']['unexcused'] }}) · đi muộn {{ $att['days']['late'] }} lần</small>
      </li>
      <li>
        <div class="row"><b>Điểm danh theo tiết (giáo viên bộ môn)</b></div>
        <small>Vắng theo tiết: {{ $att['periods']['absent'] }} tiết (có phép {{ $att['periods']['excused'] }}, không phép {{ $att['periods']['unexcused'] }}) · đi muộn {{ $att['periods']['late'] }} lần</small>
      </li>
    </ul>
    <h3 class="nt-group">Gần đây</h3>
    <ul class="list">
      @foreach ($att['recent'] as $item)
        <li>
          <div class="row"><b>{{ $item['date'] }} · {{ $item['where'] }}</b><span class="ds-badge">{{ $item['label'] }}</span></div>
          @if ($item['note'])
            <small>Ghi chú: {{ $item['note'] }}</small>
          @endif
        </li>
      @endforeach
    </ul>
  @endif
</section>
