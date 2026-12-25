{{-- Thanh chuyển trang dùng chung cho mọi trang của giáo viên chủ nhiệm. Truyền active (khoá tab đang mở); cần có $class, còn $semester (nếu có) sẽ được giữ khi chuyển trang. --}}
@php
    $hrActive = $active ?? null;
    $hrSem = isset($semester) && $semester ? ['semester' => $semester->id] : [];
    $hrPending = \App\Models\LeaveRequest::query()->where('class_id', $class->id)->where('status', \App\Enums\LeaveStatus::Pending->value)->count();
    $hrTabs = [
        'overview' => ['&#127968;', 'Tổng quan', route('teacher.homeroom.show', ['schoolClass' => $class] + $hrSem)],
        'scores' => ['&#128202;', 'Bảng điểm đầy đủ', route('teacher.homeroom.scores', ['schoolClass' => $class] + $hrSem)],
        'attendance' => ['&#9989;', 'Điểm danh', route('teacher.homeroom.attendance', $class)],
        'leave' => ['&#9993;', 'Đơn xin nghỉ'.($hrPending > 0 ? " ({$hrPending})" : ''), route('teacher.homeroom.leave', $class)],
        'conduct' => ['&#127793;', 'Rèn luyện', route('teacher.homeroom.conduct', ['schoolClass' => $class] + $hrSem)],
        'comments' => ['&#128221;', 'Nhận xét học bạ', route('teacher.homeroom.comments', ['schoolClass' => $class] + $hrSem)],
        'announce' => ['&#128227;', 'Gửi thông báo', route('teacher.homeroom.announce', $class)],
        'lookup' => ['&#128269;', 'Tra cứu', route('teacher.homeroom.lookup', ['schoolClass' => $class] + $hrSem)],
        'contacts' => ['&#128222;', 'Liên lạc phụ huynh', route('teacher.homeroom.contacts', $class)],
    ];
@endphp
<nav class="hr-actions no-print" aria-label="Chức năng lớp chủ nhiệm" data-hr-tabs>
  @foreach ($hrTabs as $hrKey => [$hrIcon, $hrLabel, $hrUrl])
    <a class="hr-action @if ($hrActive === $hrKey) hr-action--main @endif" href="{{ $hrUrl }}" @if ($hrActive === $hrKey) aria-current="page" @endif><span class="hr-ico" aria-hidden="true">{!! $hrIcon !!}</span><span>{{ $hrLabel }}</span></a>
  @endforeach
</nav>
@push('scripts')
<script src="{{ asset('js/teacher-homeroom-tabs.js') }}" defer></script>
@endpush
