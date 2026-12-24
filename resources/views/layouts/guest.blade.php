<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title>@yield('title', 'Cổng học tập') · {{ $tenTruong ?? 'THPT ABC' }}</title>
@if (! empty($logoTruong))<link rel="icon" type="image/png" href="{{ $logoTruong }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/design.css') }}">
<link rel="stylesheet" href="{{ asset('css/student.css') }}">
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
<script src="{{ asset('js/ui.js') }}"></script>
<script src="{{ asset('js/password-toggle.js') }}" defer></script>
</head>
<body>
@include('partials.icons')
<a class="skip" href="#main">Bỏ qua, đến nội dung chính</a>
@yield('content')
</body>
</html>