@php
    $vn = fn (string $value): string => str_replace('.', ',', $value);
    $rankText = ['strong' => 'Môn mạnh', 'weak' => 'Cần cải thiện'];
    // Nhãn của mọi học kỳ, theo thứ tự: thẻ nào cũng có đủ số dòng này.
    $labels = collect($charts['trends'])->flatMap(fn ($t) => $t['points'])->pluck('label', 'index')->sortKeys()->all();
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
    <p class="muted">Qua các học kỳ đã có điểm. Các thanh dùng chung thang điểm 10.</p>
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
          {{-- ĐÃ SỬA CẤU TRÚC: bỏ đường SVG, mỗi học kỳ là một thanh điểm; thiếu điểm vẫn giữ dòng để các thẻ thẳng hàng. --}}
          <ul class="ch-points">
            @foreach ($labels as $index => $label)
              @php $p = collect($trend['points'])->firstWhere('index', $index); @endphp
              <li data-i="{{ $index }}">
                <small>{{ $label }}</small>
                <b>@if ($p){{ $vn($p['average']) }}@if ($p['provisional'])<abbr title="Tạm tính">*</abbr>@endif @else — @endif</b>
                <span class="ch-bar" aria-hidden="true"><i style="width:{{ $p ? (float) $p['average'] * 10 : 0 }}%"></i></span>
              </li>
            @endforeach
          </ul>
        </article>
      @endforeach
    </div>
  </section>
@endif
