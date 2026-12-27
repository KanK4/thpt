<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class VietnameseMessagesTest extends TestCase
{
    public function test_messages_are_vietnamese(): void
    {
        $errors = Validator::make(['body' => 'a'], ['body' => 'min:5', 'title' => 'required'])->errors();

        $this->assertSame('Nội dung phải dài ít nhất 5 ký tự.', $errors->first('body'));
        $this->assertSame('Hãy nhập hoặc chọn tiêu đề.', $errors->first('title'));
        $this->assertSame('Đang hiện', __('Showing'));
    }
}
