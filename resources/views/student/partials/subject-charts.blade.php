@php
    $vn = fn (string $value): string => str_replace('.', ',', $value);
    $rankText = ['strong' => 'Môn mạnh', 'weak' => 'Cần cải thiện'];
    $semesters = $charts['trends'] === [] ? 0 : max(array_map(fn ($t) => end($t['points'])['index'], $charts['trends'])) + 1;
    $span = max(1, $charts['scale']['max'] - $charts['scale']['min']);
    // Toạ độ trong khung SVG 200 x 70.
    $x = fn (int $index): float => $semesters > 1 ? round(8 + $index * 184 / ($semesters - 1), 1) : 100;
    $y = fn (string $value): float => round(62 - ((float) $value - $charts['scale']['min']) / $span * 54, 1);
@endphp

@if ($charts['compare'] !== [])
  <section class="ds-card ch-block" aria-labelledby="h-compare">
    <h2 id="h-compare">So sánh các môn</h2>
    <p class="muted">ĐTB học kỳ đang xem, thang 10. Môn mạnh và môn cần cải thiện là so giữa các môn của cùng một học sinh.</p>
    <ul class="ch-bars">
      @foreach ($charts['compare'] as $row)
        <li class="{{ $row['rank'] ? 'ch--'.$row['rank'] : '' }}">
          <span class="ch-name">{{ $row['name'] }}@if ($row['rank']) <small>{{ $rankText[$row['rank']] }}</small>@endif</span>
          <span class="ch-track" aria-hidden="true"><span class="ch-fill" style="width:{{ (float) $row['average'] * 10 }}%"></span></span>
          <b class="ch-val">{{ $vn($row['average']) }}@if ($row['provisional'])<abbr title="Tạm tính">*</abbr>@endif</b>
        </li>
      @endforeach
    </ul>
  </section>
@endif

@if ($charts['trends'] !== [])
  <section class="ch-block" aria-labelledby="h-trends">
    <h2 id="h-trends">Xu hướng từng môn</h2>
    <p class="muted">Qua các học kỳ đã có điểm. Các ô dùng chung thang từ {{ $charts['scale']['min'] }} đến {{ $charts['scale']['max'] }}.</p>
    <div class="ch-grid">
      @foreach ($charts['trends'] as $trend)
        <article class="ds-card ch-trend">
          <div class="ch-top">
            <h3>{{ $trend['name'] }}</h3>
            @if ($trend['change'] !== null)
              @if ($trend['change'] > 0)
                <span class="ds-badge ds-badge--ok">Tăng {{ $vn(number_format($trend['change'], 1)) }}</span>
              @elseif ($trend['change'] < 0)
                <span class="ds-badge ds-badge--warn">Giảm {{ $vn(number_format(-$trend['change'], 1)) }}</span>
              @else
                <span class="ds-badge">Không đổi</span>
              @endif
            @endif
          </div>
          <svg class="ch-svg" viewBox="0 0 200 70" aria-hidden="true">
            @if (count($trend['points']) > 1)
              <polyline points="@foreach ($trend['points'] as $p){{ $x($p['index']) }},{{ $y($p['average']) }} @endforeach"/>
            @endif
            @foreach ($trend['points'] as $p)
              <circle cx="{{ $x($p['index']) }}" cy="{{ $y($p['average']) }}" r="4"/>
            @endforeach
          </svg>
          <ul class="ch-points">
            @foreach ($trend['points'] as $p)
              <li><small>{{ $p['label'] }}</small> <b>{{ $vn($p['average']) }}@if ($p['provisional'])<abbr title="Tạm tính">*</abbr>@endif</b></li>
            @endforeach
          </ul>
        </article>
      @endforeach
    </div>
  </section>
@endif
