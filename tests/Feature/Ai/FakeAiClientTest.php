<?php

namespace Tests\Feature\Ai;

use App\Enums\MessageRole;
use App\Services\Ai\AiChatMessage;
use App\Services\Ai\AiClient;
use App\Services\Ai\AiException;
use App\Services\Ai\FakeAiClient;
use Tests\TestCase;

/**
 * Bản giả của AiClient (dùng cho test của nhóm 4 và 5).
 */
class FakeAiClientTest extends TestCase
{
    public function test_tra_cau_tra_loi_co_dinh_va_ghi_lai_lan_goi(): void
    {
        $fake = new FakeAiClient('Tra loi mau');
        $messages = [new AiChatMessage(MessageRole::User, 'Hoi')];

        $this->assertInstanceOf(AiClient::class, $fake);
        $this->assertSame('Tra loi mau', $fake->generate('SYS', $messages));
        $this->assertCount(1, $fake->calls);
        $this->assertSame('SYS', $fake->calls[0]['system']);
        $this->assertSame($messages, $fake->calls[0]['messages']);
    }

    public function test_co_the_cau_hinh_de_nem_loi(): void
    {
        $fake = new FakeAiClient(AiException::notConfigured());

        $this->expectException(AiException::class);

        $fake->generate('SYS', [new AiChatMessage(MessageRole::User, 'Hoi')]);
    }

    public function test_van_ghi_lai_lan_goi_khi_nem_loi(): void
    {
        $fake = new FakeAiClient(AiException::http(500));

        try {
            $fake->generate('SYS', [new AiChatMessage(MessageRole::User, 'Hoi')]);
        } catch (AiException) {
        }

        $this->assertCount(1, $fake->calls);
    }
}