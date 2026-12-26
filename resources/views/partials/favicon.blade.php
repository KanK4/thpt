{{-- Luôn khai báo biểu tượng tab: thiếu thẻ này, trình duyệt giữ ảnh trường cũ sau khi đã xóa. --}}
<link rel="icon" type="{{ empty($logoTruong) ? 'image/svg+xml' : 'image/png' }}" href="{{ empty($logoTruong) ? asset('img/favicon.svg') : $logoTruong }}">
