<?php

/*
|--------------------------------------------------------------------------
| Chính sách đăng nhập và an ninh
|--------------------------------------------------------------------------
| GIÁ TRỊ TẠM, chờ nhà trường duyệt. Đổi ở đây, không viết cứng trong code.
*/

return [

    // Số lần nhập sai liên tiếp thì khóa tạm tài khoản
    'max_login_attempts' => 5,

    // Thời gian khóa tạm (phút)
    'lock_minutes' => 15,

    // Quản trị: nhập sai đủ số lần trên thì chặn địa chỉ IP đó trong số phút này (tính từ lần sai đầu)
    'admin_block_minutes' => 60,

    // Độ dài tối thiểu của mật khẩu mới khi đổi mật khẩu
    'min_password_length' => 8,

    // Proxy ngược được tin (biến TRUSTED_PROXIES: "*" hoặc danh sách IP cách nhau bằng dấu phẩy).
    // Để trống thì không tin proxy nào. Đọc ở đây (không đọc trong bootstrap/app.php) để còn đúng sau config:cache.
    'trusted_proxies' => env('TRUSTED_PROXIES') ?: null,

];