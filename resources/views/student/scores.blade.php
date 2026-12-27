@extends('layouts.student')

@section('title', 'Điểm học tập')

@section('content')
@php
    $vn = fn (?string $n): string => $n === null ? '—' : str_replace('.', ',', $n);
    // Điểm gốc: "8.00" -> "8,0", "8.50" -> "8,5", "7.25" -> "7,25"
    $cell = function (?string $n): string {
        if ($n === null) {
            return '—';
        }
        $text = rtrim(number_format((float) $n, 2, ',', ''), '0');

        return str_ends_with($text, ',') ? $text.'0' : $text;
    };
    $link = fn (int $semesterId): string => route('student.scores', ['student' => $student, 'semester' => $semesterId]);
    $columns = $table === null ? 0 : max(array_map(fn ($row) => count($row->regular), $table->scored) ?: [0]);
    $pass = 5.0; // mức đạt, khớp ngưỡng cảnh báo ở trang Phân tích

    // Hai nút lọc: năm học (mới nhất trước) và học kỳ của năm đang xem.
    $yearItems = [];
    $termItems = [];
    if ($semester !== null && $semesters->count() > 1) {
        foreach ($semesters->groupBy('academic_year_id')->reverse() as $list) {
            $head = $list->first();
            $target = $list->firstWhere('number', $semester->number) ?? $head;
            $yearItems[] = [
                'label' => $head->academicYear->name,
                'url' => $link($target->id),
                'active' => $head->academic_year_id === $semester->academic_year_id,
                'available' => true,
            ];
        }
        foreach ($semesters->where('academic_year_id', $semester->academic_year_id)->values() as $item) {
            $termItems[] = [
                'label' => 'Học kỳ '.$item->number,
                'url' => $link($item->id),
                'active' => $item->id === $semester->id,
                'available' => true,
            ];
        }
    }
@endphp

{{-- ĐÃ SỬA CẤU TRÚC: bọc cả trang trong .sd, thêm CSS/JS riêng cho trang này. --}}
@push('styles')<link rel="stylesheet" href="{{ asset('css/student-scores.css') }}">@endpush
<script src="{{ asset('js/student-scores.js') }}" defer></script>
<div class="sd">
<div class="head">
  <div>
    <h1>Điểm học tập</h1>
    <p class="muted">Điểm đã được giáo viên công bố</p>
    @if ($semester)
      <p class="muted">
        Đang xem: Học kỳ {{ $semester->number }} · {{ $semester->academicYear->name }}
        @if ($table !== null && $table->provisional)
          <span class="ds-badge ds-badge--warn"><svg class="i" aria-hidden="true"><use href="#info"/></svg>Có môn tạm tính</span>
        @endif
      </p>
    @endif
  </div>
  @if ($yearItems !== [])
    <div class="filters filters--row">
      @include('student.partials.filter-dropdown', ['title' => 'Năm học', 'items' => $yearItems])
      @include('student.partials.filter-dropdown', ['title' => 'Học kỳ', 'items' => $termItems])
    </div>
  @endif
</div>

@if ($table === null)
  <section class="ds-card"><p class="muted">Chưa có học kỳ nào để hiển thị.</p></section>
@elseif (! $table->hasData())
  <section class="ds-card" aria-labelledby="h-empty">
    <h2 id="h-empty">Bảng điểm</h2>
    <p class="muted">Chưa có dữ liệu</p>
  </section>
@else
  <section class="ds-card" aria-labelledby="h-scored">
    <h2 id="h-scored">Môn tính điểm</h2>
    <div class="ds-table-wrap">
      <table class="ds-table ds-table--grid sc-table">
        <caption class="sr">Bảng điểm các môn tính điểm</caption>
        <thead>
          <tr>
            <th scope="col">Môn</th>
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
            <tr id="mon-{{ $row->subjectId }}">
              <th scope="row">{{ $row->subjectName }}</th>
              @for ($i = 0; $i < $columns; $i++)
                <td>{{ $cell($row->regular[$i] ?? null) }}</td>
              @endfor
              <td>{{ $cell($row->midterm) }}</td>
              <td>{{ $cell($row->final) }}</td>
              <td class="avg">
                <span class="avg-wrap">
                  <b>{{ $vn($row->average) }}</b>@if ($row->provisional)<span class="sc-star" aria-hidden="true">*</span><span class="sr"> (tạm tính)</span>@endif
                  @if ($row->average !== null && (float) $row->average < $pass)
                    <span class="ds-badge ds-badge--warn">Dưới {{ $vn(number_format($pass, 1, '.', '')) }}</span>
                  @endif
                </span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="overall">
      <span>Điểm trung bình chung</span>
      <span class="overall-val">
        <b>{{ $vn($table->overall) }}</b>@if ($table->provisional)<span class="sc-star" aria-hidden="true">*</span><span class="sr"> (tạm tính)</span>@endif
      </span>
    </div>
    @if ($table->provisional)
      <p class="note">* Có môn tạm tính vì chưa đủ điểm. Dấu "—" là ô chưa có điểm đã công bố.</p>
    @else
      <p class="note">Dấu "—" là ô chưa có điểm đã công bố.</p>
    @endif
  </section>

  @if ($table->commented !== [])
    <section class="ds-card" aria-labelledby="h-comment">
      <h2 id="h-comment">Môn nhận xét</h2>
      <ul class="list sc-comments">
        @foreach ($table->commented as $row)
          <li>
            <div class="row">
              <b>{{ $row->subjectName }}</b>
              <span class="ds-badge {{ $row->result === null ? '' : ($row->result === \App\Enums\CommentOutcome::Pass ? 'ds-badge--ok' : 'ds-badge--warn') }}">{{ $row->result?->label() ?? 'Chưa có' }}</span>
            </div>
          </li>
        @endforeach
      </ul>
    </section>
  @endif
@endif
</div>
@endsection