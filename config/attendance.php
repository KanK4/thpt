<?php

/*
|--------------------------------------------------------------------------
| Cấu hình điểm danh (giáo viên chủ nhiệm và giáo viên bộ môn)
|--------------------------------------------------------------------------
| GIÁ TRỊ TẠM, do AI đề xuất, chờ người dùng nghiệm thu.
*/

return [

    // Được điểm danh hoặc sửa điểm danh của những ngày trong khoảng này tính lùi từ hôm nay (0 = chỉ hôm nay).
    'edit_window_days' => 7,

    // Độ dài tối đa ghi chú của một học sinh.
    'note_max_length' => 255,

    // Đơn xin nghỉ: được xin lùi tối đa bấy nhiêu ngày, mỗi đơn dài tối đa bấy nhiêu ngày.
    'leave_back_days' => 3,
    'leave_max_days' => 30,

    // "Nghỉ nhiều" ở trang lớp chủ nhiệm: vắng (có phép + không phép) từ bấy nhiêu BUỔI (điểm danh ngày)
    // hoặc từ bấy nhiêu TIẾT (điểm danh của giáo viên bộ môn, mọi môn) trong một học kỳ.
    'frequent_absence_days' => 5,
    'frequent_absence_periods' => 10,

];
