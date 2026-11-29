@extends('layouts.student')

@section('title', 'Điểm học tập')

@section('content')
@php
    $vn = fn (?string $n): string => $n === null ? '—' : str_replace('.', ',', $n);
    // Điểm gốc "8.00" -> "8", "8.50" -> "8,5"
    $cell = fn (?string $n): string => $n === null
        ? '—'
        : rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ',');
    $link = fn (int $semesterId): string => route('student.scores', ['student' => $student, 'semester' => $semesterId]);
    $columns = $table === null ? 0 : max(array_map(fn ($row) => count($row->regular), $table->scored) ?: [0]);
@endphp

<div class="head">
  <div>
    <h1>Điểm học tập</h1>
    <p class="muted">Điểm đã được giáo viên công bố</p>
    @if ($semester)
      <p class="muted">Đang xem: Học kỳ {{ $semester->number }} · {{ $semester->academicYear->name }}</p>
    @endif
  </div>
  @if ($semesters->count() > 1)
    <div class="filters">
      <nav aria-label="Chọn học kỳ">
        @foreach ($semesters as $item)
          <a class="btn" href="{{ $link($item->id) }}" @if ($item->id === $semester?->id) aria-current="true" @endif>{{ $item->academicYear->name }} · HK{{ $item->number }}</a>
        @endforeach
      </nav>
    </div>
  @endif
</div>

@if ($table === null)
  <section class="card"><p class="muted">Chưa có học kỳ nào để hiển thị.</p></section>
@elseif (! $table->hasData())
  <section class="card" aria-labelledby="h-empty">
    <h2 id="h-empty">Bảng điểm</h2>
    <p class="muted">Chưa có dữ liệu</p>
  </section>
@else
  <section class="card" aria-labelledby="h-scored">
    <h2 id="h-scored">Môn tính điểm</h2>
    <div style="overflow-x:auto">
      <table style="width:100%;border-collapse:collapse">
        <caption class="sr">Bảng điểm các môn tính điểm</caption>
        <thead>
          <tr>
            <th scope="col" style="text-align:left">Môn</th>
            @for ($i = 1; $i <= $columns; $i++)
              <th scope="col">TX{{ $i }}</th>
            @endfor
            <th scope="col">GK</th>
            <th scope="col">CK</th>
            <th scope="col">ĐTB</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($table->scored as $row)
            <tr>
              <th scope="row" style="text-align:left">{{ $row->subjectName }}</th>
              @for ($i = 0; $i < $columns; $i++)
                <td style="text-align:center">{{ $cell($row->regular[$i] ?? null) }}</td>
              @endfor
              <td style="text-align:center">{{ $cell($row->midterm) }}</td>
              <td style="text-align:center">{{ $cell($row->final) }}</td>
              <td style="text-align:center">
                <b>{{ $vn($row->average) }}</b>
                @if ($row->provisional) <small>(tạm tính)</small> @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <p class="row">
      <b>Điểm trung bình chung</b>
      <span>{{ $vn($table->overall) }}@if ($table->provisional) (tạm tính)@endif</span>
    </p>
    @if ($table->provisional)
      <p class="note">Có môn đang tạm tính vì chưa đủ điểm. Dấu "—" là ô chưa có điểm đã công bố.</p>
    @else
      <p class="note">Dấu "—" là ô chưa có điểm đã công bố.</p>
    @endif
  </section>

  @if ($table->commented !== [])
    <section class="card" aria-labelledby="h-comment">
      <h2 id="h-comment">Môn nhận xét</h2>
      <ul class="list">
        @foreach ($table->commented as $row)
          <li>
            <div class="row">
              <b>{{ $row->subjectName }}</b>
              <span>{{ $row->result?->label() ?? 'Chưa có' }}</span>
            </div>
          </li>
        @endforeach
      </ul>
    </section>
  @endif
@endif
@endsection