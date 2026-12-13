@extends('layouts.teacher')

@section('title', 'Báo lịch cho lớp')

@section('content')
<div class="tch-hero-banner">
  <div>
    <h1 class="tch-hero-title">Báo lịch cho lớp</h1>
    <p class="tch-hero-desc">
      Báo bài tập về nhà, kiểm tra hoặc việc khác. Khi gửi, học sinh và phụ huynh của lớp nhận thông báo.
      Sửa hoặc xóa mục đã gửi thì không gửi lại thông báo.
    </p>
  </div>
</div>

@if ($assignments->isEmpty())
  <div class="tch-card text-center py-5">
    <p class="mb-0 text-secondary fw-medium">Bạn chưa có phân công dạy nào trong năm học hiện tại.</p>
  </div>
@else
  <div class="tch-card mb-3">
    <h2 class="h5 fw-bold mb-3">Báo lịch mới</h2>
    <form method="POST" action="{{ route('teacher.homework.store') }}">
      @csrf
      <div class="mb-3">
        <label class="form-label fw-semibold" for="assignment_id">Lớp · Môn</label>
        <select class="form-select @error('assignment_id') is-invalid @enderror" id="assignment_id" name="assignment_id" required>
          <option value="" disabled @selected(! old('assignment_id'))>Chọn lớp và môn</option>
          @foreach ($assignments as $assignment)
            <option value="{{ $assignment->id }}" @selected((string) old('assignment_id') === (string) $assignment->id)>{{ $assignment->schoolClass->name }} · {{ $assignment->subject->name }}</option>
          @endforeach
        </select>
        @error('assignment_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
      </div>

      @include('teacher.homework.partials.fields', ['homework' => null, 'periods' => $periods])

      <div class="mt-3">
        <button class="btn btn-primary" type="submit">Gửi báo lịch</button>
      </div>
    </form>
  </div>
@endif

<div class="tch-card tch-card-flush">
  <div class="tch-card-header">
    <h2 class="tch-card-header-title">Các mục bạn đã gửi</h2>
    <span class="tch-meta-pill">{{ $homeworks->count() }} mục</span>
  </div>

  @if ($homeworks->isEmpty())
    <p class="text-secondary text-center py-4 mb-0">Bạn chưa gửi báo lịch nào.</p>
  @else
    <div class="table-responsive">
      <table class="table align-middle mb-0 tch-assignment-table">
        <caption class="visually-hidden">Danh sách báo lịch đã gửi</caption>
        <thead>
          <tr>
            <th scope="col">Ngày</th>
            <th scope="col">Loại</th>
            <th scope="col">Lớp · Môn</th>
            <th scope="col">Nội dung</th>
            <th scope="col" class="text-end"><span class="visually-hidden">Thao tác</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($homeworks as $item)
            @php
                $past = $item->due_at->lt(today());
                $what = $item->kind->label().' ngày '.$item->due_at->format('d/m/Y').' lớp '.$item->schoolClass->name.' môn '.$item->subject->name;
            @endphp
            <tr>
              <th scope="row">
                {{ $item->due_at->format('d/m/Y') }}
                @if ($item->period)
                  <small class="d-block text-secondary fw-normal">Tiết {{ $item->period->number }}</small>
                @endif
                @if ($past)
                  <span class="ds-badge ds-badge--warn mt-1">Đã qua</span>
                @endif
              </th>
              <td><span class="ds-badge">{{ $item->kind->label() }}</span></td>
              <td>{{ $item->schoolClass->name }} · {{ $item->subject->name }}</td>
              <td>
                {{ $item->title }}
                @if ($item->description)
                  <small class="d-block text-secondary">{{ $item->description }}</small>
                @endif
              </td>
              <td class="text-end">
                <div class="d-flex gap-2 justify-content-end">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.homework.edit', $item) }}" aria-label="Sửa {{ $what }}">Sửa</a>
                  <form method="POST" action="{{ route('teacher.homework.destroy', $item) }}" onsubmit="return confirm('Xóa báo lịch này? Học sinh sẽ không còn thấy mục này.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Xóa {{ $what }}">Xóa</button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection