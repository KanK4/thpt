<?php

/*
|--------------------------------------------------------------------------
| Cấu hình Trợ lý AI (Thẻ 8)
|--------------------------------------------------------------------------
| Khóa API CHỈ nằm trong .env (GEMINI_API_KEY), không viết vào đây hay vào Git.
| Tên mô hình và các giới hạn là GIÁ TRỊ TẠM, chờ duyệt.
*/

return [

    // Khóa trong bảng settings dùng làm công tắc bật/tắt AI (mặc định TẮT)
    'enabled_key' => 'ai.enabled',

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.8-flash'),
        'thinking_level' => env('GEMINI_THINKING_LEVEL', 'medium'), // để trống thì không gửi thinkingConfig
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        'timeout' => 20,            // giây
        'max_output_tokens' => 1200,
        'retries' => 2,             // số lần thử lại thêm khi Google trả 429 hoặc 5xx
        'retry_sleep_ms' => 1500,   // chờ giữa các lần thử (mili giây)
    ],

    'limits' => [
        'message_max_chars' => 1000,   // độ dài tối đa một tin của học sinh
        'history_messages' => 10,      // số tin gần nhất gửi kèm cho mô hình
        'daily_plans' => 5,            // số lần mỗi người tạo gợi ý trên trang Phân tích mỗi ngày
        'daily_messages' => 30,        // số tin tối đa mỗi học sinh mỗi ngày
        'throttle_per_minute' => 6,    // số yêu cầu tối đa mỗi phút
    ],

];