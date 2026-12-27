@php
    $isGuardian = auth()->user()->hasRole(\App\Enums\Role::Guardian);
@endphp
@push('styles')<link rel="stylesheet" href="{{ asset('css/ai-summary.css') }}">@endpush
<script src="{{ asset('js/ai-summary.js') }}" defer></script>
<section class="ai-sum" aria-labelledby="h-ai" id="ai-summary">
  <div class="ai-sum-head">
    <div>
      <h2 id="h-ai">{{ $isGuardian ? 'AI tóm tắt cho phụ huynh' : 'AI gợi ý kế hoạch học tập' }}</h2>
      <p>Chỉ gửi điểm và lịch học, không gửi họ tên. Nội dung do AI viết nên có thể sai, hãy đối chiếu với bảng điểm.</p>
    </div>
    @if ($aiEnabled)
      <form method="POST" action="{{ route('student.analysis.plan', $student) }}" data-ai-form>
        @csrf
        <input type="hidden" name="semester" value="{{ $d['semester']['id'] }}">
        <button class="ds-btn ds-btn--soft" type="submit" data-busy="AI đang viết...">{{ session('ai_summary') ? 'Tạo lại' : ($isGuardian ? 'Tạo tóm tắt' : 'Tạo kế hoạch') }}</button>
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
