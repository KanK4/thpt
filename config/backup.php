<?php

/*
|--------------------------------------------------------------------------
| Cấu hình sao lưu CSDL (Thẻ 10)
|--------------------------------------------------------------------------
| GIÁ TRỊ TẠM, chờ duyệt. Đổi ở đây hoặc trong .env, không viết cứng trong code.
*/

return [

    // Đường dẫn tới mysqldump. Trên XAMPP Windows thường là C:\xampp\mysql\bin\mysqldump.exe
    // (đặt BACKUP_MYSQLDUMP_PATH trong .env nếu mysqldump không nằm trong PATH).
    'mysqldump_path' => env('BACKUP_MYSQLDUMP_PATH', 'mysqldump'),

    // Thư mục (trong đĩa "local" của Laravel, tức storage/app/private) chứa các bản sao lưu
    'directory' => 'backups',

    // Giữ bản sao lưu bao nhiêu ngày; bản cũ hơn bị xóa sau mỗi lần sao lưu thành công
    'keep_days' => 14,

    // Thời gian chờ tối đa cho một lần chạy mysqldump (giây)
    'timeout' => 300,

];