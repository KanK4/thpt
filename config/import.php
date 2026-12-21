<?php

/*
|--------------------------------------------------------------------------
| Cấu hình nhập danh sách từ tệp (Thẻ 9)
|--------------------------------------------------------------------------
| GIÁ TRỊ TẠM, chờ duyệt. Đổi ở đây, không viết cứng trong code.
*/

return [

    'students' => [
        // Số dòng dữ liệu tối đa mỗi tệp (không tính dòng tiêu đề)
        'max_rows' => 500,//"mỗi dòng cần 2 lần băm bcrypt, khoảng 0,2 giây mỗi lần ở rounds=12").

        // Dung lượng tệp tối đa (KB), dùng ở FormRequest của nhóm 4
        'max_file_kb' => 2048,
                // Tệp tạm của lần tải lên bỏ dở bị xóa sau số giờ này (lệnh import:clean-temp)
        'temp_ttl_hours' => 24,
    ],

    'timetable' => [
        // Số dòng dữ liệu tối đa mỗi tệp thời khóa biểu (12 lớp x 35 tiết khoảng 420 dòng)
        'max_rows' => 3000,
        'max_file_kb' => 1024,
        // Bản xem trước chờ xác nhận được giữ trong bộ nhớ đệm bấy nhiêu phút
        'preview_ttl_minutes' => 30,
    ],

];
