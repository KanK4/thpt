<?php

namespace Tests\Unit;

use App\Support\RoomName;
use PHPUnit\Framework\TestCase;

class RoomNameTest extends TestCase
{
    public function test_khong_lap_chu_phong(): void
    {
        $this->assertSame('Phòng A101', RoomName::label('A101'));
        $this->assertSame('Phòng thí nghiệm Lý', RoomName::label('Phòng thí nghiệm Lý'));
        $this->assertSame('phòng A101', RoomName::label('A101', 'phòng'));
        $this->assertSame('PHÒNG Tin học', RoomName::label('PHÒNG Tin học'));
    }
}
