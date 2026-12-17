<?php

/*
|--------------------------------------------------------------------------
| Cấu hình tính điểm và phân tích học tập
|--------------------------------------------------------------------------
| Công thức theo Thông tư 22/2021/TT-BGDĐT. CHƯA KIỂM CHỨNG, chưa được thầy duyệt (Mốc 2).
| Các giá trị thập phân để dạng chuỗi nhằm tránh sai số số thực (float);
| lớp GradeCalculator sẽ tính bằng số thập phân chính xác.
*/

return [

    // Hệ số từng loại điểm: TX = thường xuyên, GK = giữa kỳ, CK = cuối kỳ
    'weights' => [
        'TX' => 1,
        'GK' => 2,
        'CK' => 3,
    ],

    // Số lần điểm TX mỗi học kỳ, tính theo số tiết cả năm của môn.
    // Duyệt từ trên xuống, gặp dòng đầu tiên có số tiết <= max_periods thì dùng count.
    // max_periods = null nghĩa là không giới hạn trên.
    'regular_count_by_periods' => [
        ['max_periods' => 35, 'count' => 2],
        ['max_periods' => 70, 'count' => 3],
        ['max_periods' => null, 'count' => 4],
    ],

    // Thang điểm
    'scale' => [
        'min' => '0',
        'max' => '10',
    ],

    // Làm tròn: số chữ số thập phân và kiểu làm tròn (8,375 thành 8,4)
    'decimals' => 1,
    'rounding' => 'half_up',

    // ĐTB cả năm = (HK1 x 1 + HK2 x 2) / 3
    'year_weights' => [
        'semester_1' => 1,
        'semester_2' => 2,
    ],

    // Ngưỡng phân tích và cảnh báo. GIÁ TRỊ TẠM, chờ thầy duyệt.
    'analysis' => [
        'decline_threshold' => '0.5',  // giảm từ mức này trở lên được coi là "môn giảm"
        'pass_score' => '5.0',         // ngưỡng đạt của môn (cần xác nhận)
        'near_pass_margin' => '0.5',   // trong khoảng này so với ngưỡng đạt là "gần ngưỡng"
    ],

    // Giới hạn khi học sinh tự đặt mục tiêu và chọn tổ hợp (Thẻ 6). GIÁ TRỊ TẠM, chờ duyệt.
    'goals' => [
        'min' => '1.0',          // mục tiêu thấp nhất cho phép
        'max' => '10.0',         // mục tiêu cao nhất cho phép
        'max_combinations' => 3, // số tổ hợp tối đa mỗi học sinh
    ],

    // Xếp loại kết quả học tập theo Thông tư 22/2021/TT-BGDĐT (theo GVCN.md mục 7). GIÁ TRỊ TẠM, chờ duyệt.
    'academic_rating' => [
        'min_scored_subjects' => 6, // cần ít nhất ngần này môn tính điểm đạt mức "strong"
        'tot' => ['min' => '6.5', 'strong' => '8.0'],
        'kha' => ['min' => '5.0', 'strong' => '6.5'],
        'dat' => ['min' => '3.5', 'strong' => '5.0'],
    ],

    // Khen thưởng (nhóm B). GIÁ TRỊ TẠM, chờ đối chiếu Thông tư 22/2021/TT-BGDĐT.
    'honors' => [
        'min_academic_rating' => 'tot', // chỉ xét từ mức học tập này trở lên: tot, kha, dat
    ],

];
