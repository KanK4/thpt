{{-- Khối AI tóm tắt. Cần: $action (URL gửi), $enabled, $fields (ô ẩn). --}}
<link rel="stylesheet" href="{{ asset('css/ai-summary.css') }}">
<script src="{{ asset('js/ai-summary.js') }}" defer></script>
<section class="ai-sum" aria-labelledby="h-ai" id="ai-summary">
  <div class="ai-sum-head">
    <div>
      <h2 id="h-ai">AI tóm tắt và đề xuất</h2>
      <p>Chỉ gửi số liệu tổng hợp, không gửi tên học sinh. Nội dung do AI viết, hãy đối chiếu trước khi dùng.</p>
    </div>
    @if ($enabled)
      <form method="POST" action="{{ $action }}" data-ai-form>
        @csrf
        @foreach ($fields as $name => $value)
          <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <button class="btn btn-primary" type="submit" data-busy="AI đang viết...">{{ session('ai_summary') ? 'Tóm tắt lại' : 'Tạo tóm tắt' }}</button>
      </form>
    @else
      <span class="ds-badge ds-badge--warn">Trợ lý AI đang tắt</span>
    @endif
  </div>
  @error('ai') <p class="ai-sum-error" role="alert">{{ $message }}</p> @enderror
  @if (session('ai_summary'))
    <div class="ai-sum-text">{{ session('ai_summary') }}</div>
  @endif
</section>
