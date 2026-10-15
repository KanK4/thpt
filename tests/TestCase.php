<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * CHỐT CHẶN AN TOÀN: mọi test dùng ứng dụng Laravel đều phải chạy trên CSDL có tên kết thúc bằng "_test".
     * Kiểm tra ngay khi ứng dụng vừa dựng xong, TRƯỚC khi bất kỳ test nào có cơ hội ghi hay xóa dữ liệu.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $config = $app['config'];
        $database = (string) $config->get('database.connections.' . $config->get('database.default') . '.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "DỪNG: test đang trỏ vào CSDL \"$database\", không phải CSDL test (tên phải kết thúc bằng _test). Kiểm tra phpunit.xml."
            );
        }

        return $app;
    }
}
