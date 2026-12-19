@php
    $hc = $d['homeroom_comment'];
@endphp
<section class="ds-card full" aria-labelledby="h-hr-comment">
  <div class="row">
    <div>
      <h2 id="h-hr-comment">Nhận xét của giáo viên chủ nhiệm</h2>
      <p class="muted">Chỉ hiện khi giáo viên đã chốt kết quả rèn luyện @if ($hc) · {{ $hc['semester_label'] }}@endif</p>
    </div>
  </div>
  @if ($hc === null)
    <p class="muted">Chưa có nhận xét được công bố.</p>
  @else
    <p style="white-space:pre-line;margin:0">{{ $hc['content'] }}</p>
  @endif
</section>
