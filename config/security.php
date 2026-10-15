<?php

/*
|--------------------------------------------------------------------------
| Chính sách đăng nhập
|--------------------------------------------------------------------------
| GIÁ TRỊ TẠM, chờ nhà trường duyệt. Đổi ở đây, không viết cứng trong code.
*/

return [

    // Số lần nhập sai liên tiếp thì khóa tạm tài khoản
    'max_login_attempts' => 5,

    // Thời gian khóa tạm (phút)
    'lock_minutes' => 15,

    // Độ dài tối thiểu của mật khẩu mới khi đổi mật khẩu
    'min_password_length' => 8,

];
