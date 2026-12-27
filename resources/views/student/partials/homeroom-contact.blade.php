{{-- Thẻ liên hệ giáo viên chủ nhiệm (học sinh, phụ huynh, admin). --}}
@php $gv = app(\App\Services\Students\HomeroomContactService::class)->for($student); @endphp
@if ($gv)
@push('styles')<link rel="stylesheet" href="{{ asset('css/extras.css') }}">@endpush
<section class="ds-card gvcn full" aria-label="Giáo viên chủ nhiệm">
  <span class="gvcn-av" aria-hidden="true">{{ $gv['name'] ? mb_strtoupper(mb_substr(\Illuminate\Support\Str::afterLast($gv['name'], ' '), 0, 1)) : '?' }}</span>
  <div class="gvcn-who">
    <h2>{{ $gv['name'] ?? 'Chưa phân công giáo viên chủ nhiệm' }}</h2>
    <p>Giáo viên chủ nhiệm lớp {{ $gv['class'] }}@if ($gv['name']) · {{ $gv['phone'] ?? 'chưa có số điện thoại' }}@endif</p>
  </div>
  @php $canMessage = $gv['name'] && (auth()->user()->hasRole(\App\Enums\Role::Student) || auth()->user()->hasRole(\App\Enums\Role::Guardian)); @endphp
  @if ($gv['phone'] || $canMessage)
    <div class="gvcn-act">
      @if ($canMessage)
      <a class="ds-btn ds-btn--soft ds-btn--sm" href="{{ route('student.messages', $student) }}">Nhắn tin</a>
      @endif
      @if ($gv['phone'])
      <a class="ds-btn ds-btn--primary ds-btn--sm" href="tel:{{ $gv['tel'] }}">Gọi điện</a>
            <button type="button" class="ds-btn ds-btn--outline ds-btn--sm" data-copy="{{ $gv['phone'] }}" hidden>Sao chép số</button>
      @endif
    </div>
  @endif
</section>
<script src="{{ asset('js/extras.js') }}" defer></script>
@endif
