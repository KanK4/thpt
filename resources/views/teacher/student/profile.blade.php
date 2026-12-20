@extends('layouts.teacher')

@section('title', 'Hồ sơ '.$student->full_name)

@section('content')
@php
    $vn = static fn (?string $number): string => $number === null ? '—' : str_replace('.', ',', $number);
    $raw = static fn (?string $value): string => $value === null ? '—' : rtrim(rtrim(number_format((float) $value, 2, ',', ''), '0'), ',');
    $isHomeroom = $mode === 'homeroom';
    $att = $profile['attendance'];
@endphp

@if ($isHomeroom)
  @include('teacher.homeroom._tabs')
@endif

<div class="tch-sheet-header-card">
  <div class="tch-sheet-main-bar">
    <div class="tch-sheet-title-wrap">
      <div class="tch-sheet-badge-icon" aria-hidden="true">{{ $class->name }}</div>
      <div>
        <h1 class="h3 fw-bold mb-1">{{ $student->full_name }}</h1>
        <div class="tch-meta-list">
          <span class="tch-meta-pill">Mã <strong>{{ $student->student_code }}</strong></span>
          <span class="tch-meta-pill">Lớp <strong>{{ $class->name }}</strong></span>
          <span class="tch-meta-pill">Học kỳ <strong>{{ $semester->number }}</strong></span>
          @if (! $isHomeroom)
            <span class="tch-meta-pill">Môn <strong>{{ $subject->name }}</strong></span>
          @endif
        </div>
      </div>
    </div>
    <a class="tch-back-link" href="{{ $backUrl }}">{{ $backLabel }}</a>

    <nav class="tch-semester-nav" aria-label="Chọn học kỳ">
      <ul class="nav nav-pills gap-1 mb-0">
        @foreach ($semesters as $item)
          <li class="nav-item">
            <a class="nav-link @if ($item->id === $semester->id) active @endif"
               href="{{ route($routeName, $routeParams + ['semester' => $item->id]) }}"
               @if ($item->id === $semester->id) aria-current="page" @endif>Học kỳ {{ $item->number }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>

  @if ($isHomeroom)
    <div class="mt-3">
      <a class="btn btn-outline-primary" href="{{ route('teacher.homeroom.report-card', ['schoolClass' => $class, 'studentId' => $student->id, 'semester' => $semester->id]) }}">Xem phiếu điểm để in</a>
    </div>
  @endif
</div>

<p class="text-secondary small mb-3">
  Chỉ tính điểm đã công bố.
  @if ($isHomeroom)
    Bạn là giáo viên chủ nhiệm nên xem được toàn bộ hồ sơ của em.
  @else
    Bạn chỉ xem được phần môn {{ $subject->name }} của em, không có điểm môn khác, rèn luyện hay nhận xét của giáo viên khác.
  @endif
</p>

@if ($isHomeroom)
  <div class="row g-3 mb-3">
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Điểm trung bình các môn</p>
        <p class="display-6 fw-bold mb-0">{{ $vn($profile['overall']) }}@if ($profile['overall'] !== null && $profile['provisional']) <span aria-hidden="true">*</span><span class="visually-hidden">(có môn tạm tính)</span>@endif</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Kết quả học tập</p>
        <p class="h2 fw-bold mb-0">{{ $profile['rating']?->label() ?? 'Chưa xếp loại' }}</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Kết quả rèn luyện</p>
        <p class="h2 fw-bold mb-0">{{ $profile['conduct']['level']?->label() ?? 'Chưa đánh giá' }}</p>
        @if ($profile['conduct']['level'] !== null)
          <p class="small text-secondary mb-0">{{ $profile['conduct']['published'] ? 'Đã chốt' : 'Chưa chốt (học sinh, phụ huynh chưa xem được)' }}</p>
        @endif
      </div>
    </div>
  </div>

  <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-subjects">
    <div class="tch-card-header">
      <h2 id="h-subjects" class="tch-card-header-title">Điểm trung bình từng môn</h2>
      <span class="tch-meta-pill">{{ count($profile['subjects']) + count($profile['commented']) }} môn</span>
    </div>
    @if ($profile['subjects'] === [] && $profile['commented'] === [])
      <p class="p-3 mb-0 text-secondary">Chưa có điểm đã công bố trong học kỳ này.</p>
    @else
      <div class="table-responsive" role="region" aria-label="Điểm từng môn" tabindex="0" style="max-height: 28rem; overflow: auto;">
        <table class="table align-middle mb-0">
          <caption class="visually-hidden">Điểm trung bình từng môn của {{ $student->full_name }}</caption>
          <thead>
            <tr>
              <th scope="col">Môn</th>
              <th scope="col" class="text-end">Điểm</th>
              <th scope="col">Mức</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($profile['subjects'] as $item)
              <tr>
                <th scope="row">{{ $item['name'] }}</th>
                <td class="text-end">{{ $vn($item['average']) }}@if ($item['provisional'])<span aria-hidden="true">*</span><span class="visually-hidden">(tạm tính)</span>@endif</td>
                <td>@if ($item['below'])<span class="badge text-bg-danger">Dưới 5,0</span>@else<span class="text-secondary">—</span>@endif</td>
              </tr>
            @endforeach
            @foreach ($profile['commented'] as $item)
              <tr>
                <th scope="row">{{ $item['name'] }} (môn nhận xét)</th>
                <td class="text-end">{{ $item['passed'] ? 'Đạt' : 'Chưa đạt' }}</td>
                <td>@if (! $item['passed'])<span class="badge text-bg-danger">Chưa đạt</span>@else<span class="text-secondary">—</span>@endif</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="small text-secondary p-3 mb-0">Dấu * là tạm tính (chưa đủ điểm).</p>
    @endif
  </section>

  <section class="tch-card mb-3" aria-labelledby="h-alerts">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <h2 id="h-alerts" class="h5 fw-bold mb-0">Cảnh báo sớm</h2>
      <span class="tch-meta-pill">{{ count($profile['insights']) }} cảnh báo</span>
    </div>
    @if ($profile['insights'] === [])
      <p class="text-secondary mb-0">Chưa có cảnh báo nào trong học kỳ này.</p>
    @else
      <ul class="list-unstyled mb-0">
        @foreach ($profile['insights'] as $insight)
          <li class="border-top py-2">
            <span class="ds-badge">{{ $insight->kind->label() }}</span>
            <span class="ms-1">{{ $insight->message() }}</span>
          </li>
        @endforeach
      </ul>
    @endif
  </section>
@else
  <div class="row g-3 mb-3">
    @if ($profile['kind'] === 'score')
      <div class="col-md-4">
        <div class="tch-card h-100">
          <p class="small text-secondary fw-semibold mb-1">ĐTB môn {{ $subject->name }}</p>
          <p class="display-6 fw-bold mb-0">{{ $vn($profile['average']) }}@if ($profile['average'] !== null && $profile['provisional']) <span aria-hidden="true">*</span><span class="visually-hidden">(tạm tính)</span>@endif</p>
          @if ($profile['below'])
            <p class="mb-0"><span class="badge text-bg-danger">Dưới 5,0</span></p>
          @endif
        </div>
      </div>
      <div class="col-md-4">
        <div class="tch-card h-100">
          <p class="small text-secondary fw-semibold mb-1">So với học kỳ trước</p>
          @if ($profile['change'] === null)
            <p class="h5 fw-bold mb-0">Chưa có để so sánh</p>
          @else
            @php
                $abs = abs($profile['change']);
                $amount = intdiv($abs, 10).','.($abs % 10);
            @endphp
            <p class="h2 fw-bold mb-0">
              @if ($profile['change'] > 0) Tăng {{ $amount }}
              @elseif ($profile['change'] < 0) Giảm {{ $amount }}
              @else Không đổi
              @endif
            </p>
            <p class="small text-secondary mb-0">Học kỳ trước: {{ $vn($profile['previous']) }}</p>
          @endif
        </div>
      </div>
    @else
      <div class="col-md-4">
        <div class="tch-card h-100">
          <p class="small text-secondary fw-semibold mb-1">Kết quả môn {{ $subject->name }}</p>
          <p class="h2 fw-bold mb-0">{{ $profile['passed'] === null ? 'Chưa có kết quả' : ($profile['passed'] ? 'Đạt' : 'Chưa đạt') }}</p>
        </div>
      </div>
    @endif
    <div class="col-md-4">
      <div class="tch-card h-100">
        <p class="small text-secondary fw-semibold mb-1">Tiết vắng môn này</p>
        <p class="display-6 fw-bold mb-0">{{ $att['periods']['excused'] + $att['periods']['unexcused'] }}</p>
        <p class="small text-secondary mb-0">Đi muộn {{ $att['periods']['late'] }} lần</p>
      </div>
    </div>
  </div>

  @if ($profile['kind'] === 'score')
    <section class="tch-card tch-card-flush mb-3" aria-labelledby="h-raw">
      <div class="tch-card-header">
        <h2 id="h-raw" class="tch-card-header-title">Các cột điểm đã công bố</h2>
        <span class="tch-meta-pill">{{ count($profile['scores']) }} điểm</span>
      </div>
      @if ($profile['scores'] === [])
        <p class="p-3 mb-0 text-secondary">Chưa có điểm đã công bố trong học kỳ này.</p>
      @else
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <caption class="visually-hidden">Điểm từng cột của {{ $student->full_name }} môn {{ $subject->name }}</caption>
            <thead>
              <tr>
                <th scope="col">Cột điểm</th>
                <th scope="col" class="text-end">Điểm</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($profile['scores'] as $item)
                <tr>
                  <th scope="row">{{ $item['label'] }}</th>
                  <td class="text-end">{{ $raw($item['value']) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>
  @endif
@endif

<section class="tch-card tch-card-flush mb-3" aria-labelledby="h-att">
  <div class="tch-card-header">
    <h2 id="h-att" class="tch-card-header-title">{{ $isHomeroom ? 'Chuyên cần trong học kỳ' : 'Điểm danh tiết môn '.$subject->name }}</h2>
  </div>
  <div class="p-3">
    <div class="tch-meta-list mb-3">
      @if ($isHomeroom)
        <span class="tch-meta-pill">Buổi vắng <strong>{{ $att['days']['excused'] + $att['days']['unexcused'] }}</strong> (có phép {{ $att['days']['excused'] }}, không phép {{ $att['days']['unexcused'] }})</span>
        <span class="tch-meta-pill">Buổi đi muộn <strong>{{ $att['days']['late'] }}</strong></span>
      @endif
      <span class="tch-meta-pill">Tiết vắng <strong>{{ $att['periods']['excused'] + $att['periods']['unexcused'] }}</strong> (có phép {{ $att['periods']['excused'] }}, không phép {{ $att['periods']['unexcused'] }})</span>
      <span class="tch-meta-pill">Tiết đi muộn <strong>{{ $att['periods']['late'] }}</strong></span>
    </div>
    @if ($att['recent'] === [])
      <p class="text-secondary mb-0">Chưa có lần vắng hoặc đi muộn nào trong học kỳ này.</p>
    @else
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <caption class="visually-hidden">Các lần vắng hoặc đi muộn gần nhất</caption>
          <thead>
            <tr>
              <th scope="col">Ngày</th>
              <th scope="col">Buổi hoặc tiết</th>
              <th scope="col">Trạng thái</th>
              <th scope="col">Ghi chú</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($att['recent'] as $item)
              <tr>
                <td>{{ $item['date'] }}</td>
                <td>{{ $item['where'] }}</td>
                <td>{{ $item['label'] }}</td>
                <td>{{ $item['note'] ?? '' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="small text-secondary mt-2 mb-0">Hiện tối đa 10 lần gần nhất.</p>
    @endif
  </div>
</section>

@if ($isHomeroom)
  <section class="tch-card mb-3" aria-labelledby="h-conduct">
    <h2 id="h-conduct" class="h5 fw-bold mb-3">Rèn luyện và nhận xét</h2>
    <dl class="row mb-0">
      <dt class="col-sm-3">Rèn luyện học kỳ {{ $semester->number }}</dt>
      <dd class="col-sm-9">
        {{ $profile['conduct']['level']?->label() ?? 'Chưa đánh giá' }}
        @if ($profile['conduct']['level'] !== null)
          ({{ $profile['conduct']['published'] ? 'đã chốt' : 'chưa chốt' }})
        @endif
        @if ($profile['conduct']['note'])
          <div class="small text-secondary">{{ $profile['conduct']['note'] }}</div>
        @endif
      </dd>
      @if ($profile['conduct']['year'] !== null)
        <dt class="col-sm-3">Rèn luyện cả năm</dt>
        <dd class="col-sm-9">{{ $profile['conduct']['year']->label() }}</dd>
      @endif
      <dt class="col-sm-3">Nhận xét học bạ</dt>
      <dd class="col-sm-9">{{ $profile['homeroom_comment'] ?? 'Chưa có nhận xét.' }}</dd>
      <dt class="col-sm-3">Nhận xét môn</dt>
      <dd class="col-sm-9">
        @if ($profile['subject_comments'] === [])
          Chưa có nhận xét môn nào.
        @else
          <ul class="list-unstyled mb-0">
            @foreach ($profile['subject_comments'] as $item)
              <li class="mb-2">
                <span class="fw-semibold">{{ $item['subject'] }}</span>@if ($item['writer']) <span class="small text-secondary">({{ $item['writer'] }})</span>@endif
                <div>{{ $item['content'] }}</div>
              </li>
            @endforeach
          </ul>
        @endif
      </dd>
    </dl>
  </section>
@else
  <section class="tch-card mb-3" aria-labelledby="h-comment">
    <h2 id="h-comment" class="h5 fw-bold mb-2">Nhận xét môn {{ $subject->name }}</h2>
    <p class="mb-2">{{ $profile['comment'] ?? 'Chưa có nhận xét.' }}</p>
    <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.subject.comments', ['assignment' => $routeParams['assignment'], 'semester' => $semester->id]) }}">Mở trang nhận xét môn</a>
  </section>
@endif
@endsection
