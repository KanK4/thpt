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
    {{-- Câu đầy đủ cho trình đọc màn hình; ba ô số bên dưới là bản nhìn. --}}
    <p class="sr">Vắng cả ngày: {{ $att['days']['absent'] }} buổi (có phép {{ $att['days']['excused'] }}, không phép {{ $att['days']['unexcused'] }}) · đi muộn {{ $att['days']['late'] }} lần</p>
    <p class="sr">Vắng theo tiết: {{ $att['periods']['absent'] }} tiết (có phép {{ $att['periods']['excused'] }}, không phép {{ $att['periods']['unexcused'] }}) · đi muộn {{ $att['periods']['late'] }} lần</p>
    <ul class="att-stats" aria-hidden="true">
      <li><b>{{ $att['days']['absent'] }}</b><span>buổi vắng cả ngày</span><small>Có phép {{ $att['days']['excused'] }}, không phép {{ $att['days']['unexcused'] }}</small></li>
      <li><b>{{ $att['periods']['absent'] }}</b><span>tiết vắng</span><small>Có phép {{ $att['periods']['excused'] }}, không phép {{ $att['periods']['unexcused'] }}</small></li>
      <li><b>{{ $att['days']['late'] + $att['periods']['late'] }}</b><span>lần đi muộn</span><small>Theo ngày {{ $att['days']['late'] }}, theo tiết {{ $att['periods']['late'] }}</small></li>
    </ul>
    <h3 class="nt-group">Gần đây</h3>
    @foreach (collect($att['recent'])->values()->chunk(3) as $group)
      @if (! $loop->first && $loop->index === 1)<details class="att-more"><summary>Xem thêm các lần trước</summary>@endif
      <ul class="att-log">
        @foreach ($group as $item)
          <li>
            <div class="row"><b>{{ $item['date'] }} · {{ $item['where'] }}</b><span class="ds-badge">{{ $item['label'] }}</span></div>
            @if ($item['note'])
              <small>Ghi chú: {{ $item['note'] }}</small>
            @endif
          </li>
        @endforeach
      </ul>
      @if (! $loop->first && $loop->last)</details>@endif
    @endforeach
  @endif
</section>
