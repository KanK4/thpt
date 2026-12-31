@extends('layouts.student')

@section('title', 'Tổ hợp xét tuyển')

@push('scripts')
<script src="{{ asset('js/student-goals.js') }}" defer></script>
@endpush

@section('content')
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-goals.css') }}">@endpush
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-combinations.css') }}">@endpush
@php
    $vn = fn (?string $n): string => $n === null ? '—' : str_replace('.', ',', $n);
    // Tổ hợp đủ điểm và có tổng cao nhất.
    $best = $results->filter(fn ($r) => $r['total'] !== null)->sortByDesc(fn ($r) => (float) $r['total'])->first();
@endphp

<div class="head">
  <div>
    <h1>Tổ hợp xét tuyển</h1>
    <p class="muted">Chọn tối đa {{ $max }} tổ hợp để xem điểm tham khảo</p>
  </div>
</div>

@if (session('status'))
  <div class="ds-alert ds-alert--ok" role="status">
    <svg class="i" aria-hidden="true"><use href="#info"/></svg>
    <div><b>Đã xong</b><p>{{ session('status') }}</p></div>
  </div>
@endif

@if ($errors->any())
  <div class="ds-alert ds-alert--bad" role="alert">
    <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
    <div>
      <b>Chưa lưu được</b>
      @foreach ($errors->all() as $message)
        <p>{{ $message }}</p>
      @endforeach
    </div>
  </div>
@endif

@if ($best)
  <section class="gl-hero" aria-label="Tổ hợp có điểm cao nhất">
    <div class="gl-ring">
      <svg viewBox="0 0 120 120" aria-hidden="true">
        <circle cx="60" cy="60" r="52"/>
        <circle class="gl-arc" cx="60" cy="60" r="52" pathLength="100" style="--p:{{ round($best['total'] / $best['max'] * 100) }}"/>
      </svg>
      <p><b data-count="{{ $best['total'] }}">{{ $vn($best['total']) }}</b><small>/ {{ $vn($best['max']) }}</small></p>
    </div>
    <div class="gl-hero-text">
      <h2>Điểm cao nhất trong các tổ hợp đã chọn</h2>
      <p class="gl-big">{{ $best['code'] }} · {{ $best['name'] }}</p>
      <p>{{ $best['source_label'] }}{{ $best['provisional'] ? ', có điểm tạm tính' : '' }}</p>
    </div>
  </section>
@endif

<div class="gl-layout {{ $canManage ? '' : 'gl-layout--one' }}">
  <section aria-labelledby="h-choices">
    <h2 id="h-choices">Tổ hợp đã chọn ({{ $choices->count() }}/{{ $max }})</h2>
    @if ($choices->isEmpty())
      <p class="gl-empty">{{ auth()->user()->hasRole(\App\Enums\Role::Guardian) ? 'Con' : 'Bạn' }} chưa chọn tổ hợp nào.</p>
    @else
      <ul class="gl-grid">
        @foreach ($choices as $choice)
          @php $r = $results->get($choice->combination_id); @endphp
          <li class="gl-card">
            <div class="gl-card-top">
              <h3>{{ $choice->combination->code }}</h3>
              @if ($r && $r['total'] !== null)
                <b class="gl-num" data-count="{{ $r['total'] }}">{{ $vn($r['total']) }}</b>
              @else
                <span class="ds-badge ds-badge--warn">Chưa đủ điểm</span>
              @endif
            </div>
            <p class="gl-note">{{ $choice->combination->name }}<br>{{ $choice->score_source->label() }}{{ $r && $r['provisional'] ? ', có điểm tạm tính' : '' }}</p>
            @if ($r)
              <div class="cb-stack" aria-hidden="true">
                {{-- Mỗi môn một vạch, đầy vạch là 10 điểm --}}
                @foreach ($r['parts'] as $part)<span><i style="width:{{ $part['average'] * 10 }}%"></i></span>@endforeach
                @foreach ($r['missing'] as $name)<span></span>@endforeach
              </div>
              <ul class="cb-parts">
                @foreach ($r['parts'] as $part)<li><span>{{ $part['name'] }}</span><b>{{ $vn($part['average']) }}</b></li>@endforeach
                @foreach ($r['missing'] as $name)<li class="cb-miss"><span>{{ $name }}</span><b>—</b></li>@endforeach
              </ul>
            @endif
            @if ($canManage)
              <form method="POST" action="{{ route('student.combinations.destroy', [$student, $choice]) }}">
                @csrf
                @method('DELETE')
                <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" aria-label="Bỏ tổ hợp {{ $choice->combination->code }}">Bỏ tổ hợp</button>
              </form>
            @endif
          </li>
        @endforeach
      </ul>
      <p class="note">Điểm tổ hợp chỉ để tham khảo, không phải điểm xét tuyển.</p>
    @endif
  </section>

  @if ($canManage)
    <section class="ds-card gl-form" aria-labelledby="h-form">
      <h2 id="h-form">Chọn tổ hợp hoặc đổi nguồn điểm</h2>
      <form method="POST" action="{{ route('student.combinations.store', $student) }}">
        @csrf
        <div class="field">
          <label for="combination_id">Tổ hợp</label>
          <select id="combination_id" name="combination_id" required>
            @foreach ($combinations as $combination)
              <option value="{{ $combination->id }}" @selected((string) old('combination_id') === (string) $combination->id)>{{ $combination->code }} · {{ $combination->name }}</option>
            @endforeach
          </select>
        </div>
        <fieldset class="cb-seg">
          <legend>Nguồn điểm</legend>
          @foreach ($sources as $source)
            <label><input type="radio" name="score_source" value="{{ $source->value }}" required @checked(old('score_source', $sources[0]->value) === $source->value)><span>{{ $source->label() }}</span></label>
          @endforeach
        </fieldset>
        <button class="ds-btn ds-btn--primary" type="submit">Lưu tổ hợp</button>
      </form>
      <p class="note">Chọn lại tổ hợp đã có thì chỉ đổi nguồn điểm. Nguồn "Cả năm" cần đủ điểm cả hai học kỳ.</p>
    </section>
  @endif
</div>
@endsection
