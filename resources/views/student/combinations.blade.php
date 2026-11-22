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
  <div class="alert a-goal" role="status"><div><b>Đã xong</b><p>{{ session('status') }}</p></div></div>
@endif

@if ($errors->any())
  <div class="alert a-bad" role="alert">
    <div>
      <b>Chưa lưu được</b>
      @foreach ($errors->all() as $message)
        <p>{{ $message }}</p>
      @endforeach
    </div>
  </div>
@endif

<section class="card" aria-labelledby="h-choices">
  <h2 id="h-choices">Tổ hợp đã chọn</h2>
  @if ($choices->isEmpty())
    <p class="muted">Bạn chưa chọn tổ hợp nào.</p>
  @else
    <ul class="list">
      @foreach ($choices as $choice)
        @php($r = $results->get($choice->combination_id))
        <li>
          <div class="row">
            <b>{{ $choice->combination->code }} · {{ $choice->combination->name }}</b>
            <span>{{ $choice->score_source->label() }}</span>
          </div>
          @if ($r !== null)
            @if ($r['total'] !== null)
              <p class="big">{{ $vn($r['total']) }} / {{ $vn($r['max']) }}</p>
            @else
              <p class="big">Chưa đủ điểm</p>
              @if ($r['missing'] !== [])
                <p class="note">Thiếu điểm: {{ implode(', ', $r['missing']) }}.</p>
              @endif
            @endif
            @if ($r['provisional'])
              <p class="note">Có môn dùng điểm tạm tính.</p>
            @endif
          @endif
          @if ($canManage)
            <form method="POST" action="{{ route('student.combinations.destroy', [$student, $choice]) }}">
              @csrf
              @method('DELETE')
              <button type="submit" aria-label="Bỏ tổ hợp {{ $choice->combination->code }}">Bỏ tổ hợp</button>
            </form>
          @endif
        </li>
      @endforeach
    </ul>
    <p class="note">Điểm tổ hợp chỉ để tham khảo, không phải điểm xét tuyển.</p>
  @endif
</section>

@if ($canManage)
  <section class="card" aria-labelledby="h-form">
    <h2 id="h-form">Chọn tổ hợp hoặc đổi nguồn điểm</h2>
    <form method="POST" action="{{ route('student.combinations.store', $student) }}">
      @csrf
      <p>
        <label for="combination_id">Tổ hợp</label><br>
        <select id="combination_id" name="combination_id" required>
          @foreach ($combinations as $combination)
            <option value="{{ $combination->id }}" @selected((string) old('combination_id') === (string) $combination->id)>{{ $combination->code }} · {{ $combination->name }}</option>
          @endforeach
        </select>
      </p>
      <p>
        <label for="score_source">Nguồn điểm</label><br>
        <select id="score_source" name="score_source" required>
          @foreach ($sources as $source)
            <option value="{{ $source->value }}" @selected(old('score_source') === $source->value)>{{ $source->label() }}</option>
          @endforeach
        </select>
      </p>
      <button type="submit">Lưu tổ hợp</button>
    </form>
    <p class="note">Chọn lại tổ hợp đã có thì chỉ đổi nguồn điểm. Nguồn "Cả năm" cần đủ điểm cả hai học kỳ.</p>
  </section>
@endif
@endsection