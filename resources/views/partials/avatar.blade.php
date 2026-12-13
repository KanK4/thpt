{{-- Ảnh đại diện hoặc chữ cái đầu. Tham số: user, initials, class, px. --}}
@php($url = $user->avatarUrl())
@if ($url)
<span class="{{ $class }} has-img" aria-hidden="true"><img src="{{ $url }}" alt="" width="{{ $px }}" height="{{ $px }}"></span>
@else
<span class="{{ $class }}" aria-hidden="true">{{ $initials }}</span>
@endif