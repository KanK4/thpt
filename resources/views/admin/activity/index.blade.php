@extends('layouts.admin')

@section('title', 'Nhật ký hoạt động')

@section('content')
<div class="ds-banner adm-banner mb-3">
  <div class="adm-banner-main">
    <span class="adm-banner-ico" aria-hidden="true"><svg class="i"><use href="#a-log"/></svg></span>
    <div>
      <h1>Nhật ký hoạt động</h1>
      <p>Ai đã làm gì, vào lúc nào. {{ $logs->total() }} dòng khớp bộ lọc.</p>
    </div>
  </div>
</div>

@if ($errors->any())
  <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif

<form method="GET" action="{{ route('admin.activity.index') }}" class="adm-card mb-3">
  <div class="adm-card-body adm-tt-filter">
    <div>
      <label class="ds-label" for="action">Hành động</label>
      <select class="form-select" id="action" name="action">
        <option value="">Tất cả</option>
        @foreach ($actions as $a) <option value="{{ $a->value }}" @selected(($filters['action'] ?? '') === $a->value)>{{ $a->label() }}</option> @endforeach
      </select>
    </div>
    <div>
      <label class="ds-label" for="user">Người làm</label>
      <select class="form-select" id="user" name="user">
        <option value="">Tất cả</option>
        @foreach ($users as $u) <option value="{{ $u->id }}" @selected((int) ($filters['user'] ?? 0) === $u->id)>{{ $u->full_name ?: $u->username }}</option> @endforeach
      </select>
    </div>
    <div>
      <label class="ds-label" for="from">Từ ngày</label>
      <input type="date" class="form-control" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
    </div>
    <div>
      <label class="ds-label" for="to">Đến ngày</label>
      <input type="date" class="form-control" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
    </div>
    <button class="ds-btn ds-btn--primary" type="submit">Lọc</button>
    <a class="ds-btn ds-btn--soft" href="{{ route('admin.activity.index') }}">Xóa lọc</a>
  </div>
</form>

<section class="adm-card">
  @if ($logs->isEmpty())
    <p class="adm-empty">Không có hoạt động nào khớp bộ lọc.</p>
  @else
    <ul class="adm-log">
      @foreach ($logs as $log)
        <li>
          <time datetime="{{ $log->created_at?->toIso8601String() }}">{{ $log->created_at?->format('H:i d/m/Y') }}</time>
          <div>
            <b>{{ \App\Enums\ActivityAction::tryFrom($log->action)?->label() ?? $log->action }}</b>
            <span>{{ $log->user?->full_name ?: ($log->user?->username ?? 'Hệ thống') }}</span>
            @php($lines = $details->lines($log->details))
            @if ($lines)
              <details>
                <summary>Chi tiết</summary>
                <dl class="adm-log-detail">
                  @foreach ($lines as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                  @endforeach
                </dl>
              </details>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
    <div class="adm-card-body pt-2">{{ $logs->links('pagination::bootstrap-5') }}</div>
  @endif
</section>
@endsection
