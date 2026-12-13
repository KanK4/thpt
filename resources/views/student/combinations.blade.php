@extends('layouts.student')

@section('title', 'Tổ hợp xét tuyển')

@section('content')
@php
    $vn = fn (?string $n): string => $n === null ? '—' : str_replace('.', ',', $n);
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

<section class="sec" aria-labelledby="h-choices">
  <div class="sec-head">
    <h2 id="h-choices">Tổ hợp đã chọn</h2>
    <span class="ds-badge">{{ $choices->count() }}/{{ $max }} tổ hợp</span>
  </div>
  @if ($choices->isEmpty())
    <div class="ds-card tt-empty">
      <svg class="i" aria-hidden="true"><use href="#cap"/></svg>
      <p class="muted">Bạn chưa chọn tổ hợp nào.</p>
    </div>
  @else
    <div class="combos">
      @foreach ($choices as $choice)
        @php($r = $results->get($choice->combination_id))
        <article class="ds-card combo">
          <div class="combo-top">
            <h3>{{ $choice->combination->code }}</h3>
            <span class="ds-badge">{{ $choice->score_source->label() }}</span>
          </div>
          <p class="combo-name muted" title="{{ $choice->combination->name }}">{{ $choice->combination->name }}</p>

          <div class="combo-body">
            @if ($r !== null)
              @if ($r['total'] !== null)
                <p class="combo-total">
                  <span class="sr">{{ $vn($r['total']) }} / {{ $vn($r['max']) }}</span>
                  <span class="combo-total-vis" aria-hidden="true"><b>{{ $vn($r['total']) }}</b><small>/ {{ $vn($r['max']) }}</small></span>
                </p>
              @else
                <p class="combo-total combo-total--none"><b>Chưa đủ điểm</b></p>
                @if ($r['missing'] !== [])
                  <p class="note">Thiếu điểm: {{ implode(', ', $r['missing']) }}.</p>
                @endif
              @endif
              @if ($r['provisional'])
                <div class="badges"><span class="ds-badge ds-badge--warn"><svg class="i" aria-hidden="true"><use href="#info"/></svg>Có môn dùng điểm tạm tính.</span></div>
              @endif
            @endif
          </div>

          @if ($canManage)
            <form method="POST" action="{{ route('student.combinations.destroy', [$student, $choice]) }}">
              @csrf
              @method('DELETE')
              <button class="ds-btn ds-btn--danger ds-btn--sm" type="submit" aria-label="Bỏ tổ hợp {{ $choice->combination->code }}">Bỏ tổ hợp</button>
            </form>
          @endif
        </article>
      @endforeach
    </div>
    <p class="note">Điểm tổ hợp chỉ để tham khảo, không phải điểm xét tuyển.</p>
  @endif
</section>

@if ($canManage)
  <section class="ds-card" aria-labelledby="h-form">
    <h2 id="h-form">Chọn tổ hợp hoặc đổi nguồn điểm</h2>
    <form method="POST" action="{{ route('student.combinations.store', $student) }}">
      @csrf
      <div class="combo-form">
        <div class="field">
          <label for="combination_id">Tổ hợp</label>
          <select id="combination_id" name="combination_id" required>
            @foreach ($combinations as $combination)
              <option value="{{ $combination->id }}" @selected((string) old('combination_id') === (string) $combination->id)>{{ $combination->code }} · {{ $combination->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label for="score_source">Nguồn điểm</label>
          <select id="score_source" name="score_source" required>
            @foreach ($sources as $source)
              <option value="{{ $source->value }}" @selected(old('score_source') === $source->value)>{{ $source->label() }}</option>
            @endforeach
          </select>
        </div>
        <button class="ds-btn ds-btn--primary" type="submit">Lưu tổ hợp</button>
      </div>
    </form>
    <p class="note">Chọn lại tổ hợp đã có thì chỉ đổi nguồn điểm. Nguồn "Cả năm" cần đủ điểm cả hai học kỳ.</p>
  </section>
@endif
@endsection