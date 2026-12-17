<?php

namespace Tests\Feature\Homeroom;

use App\Enums\AcademicRating;
use App\Models\Student;
use App\Services\Homeroom\ClassHonorService;
use Tests\TestCase;

class ClassHonorServiceTest extends TestCase
{
    /** @param array<int, array{average: string, provisional: bool, below: bool}> $cells @param array<int, bool> $comments */
    private function row(int $id, ?AcademicRating $rating, ?string $overall, bool $provisional = false, array $cells = [], array $comments = []): array
    {
        $student = new Student();
        $student->forceFill(['id' => $id, 'student_code' => sprintf('HS%03d', $id), 'full_name' => "Hoc sinh {$id}"]);

        return [
            'student' => $student, 'cells' => $cells, 'comments' => $comments,
            'overall' => $overall, 'provisional' => $provisional, 'rating' => $rating,
        ];
    }

    public function test_khen_thuong_chi_gom_hoc_tap_tot_du_diem_xep_theo_dtb_giam_dan(): void
    {
        $rows = [
            $this->row(1, AcademicRating::Tot, '8.4'),
            $this->row(2, AcademicRating::Tot, '9.1'),
            $this->row(3, AcademicRating::Tot, '8.9', true),
            $this->row(4, AcademicRating::Kha, '7.0'),
            $this->row(5, null, null),
        ];

        $lists = (new ClassHonorService())->build($rows, [], []);

        $this->assertSame([2, 1], array_map(fn (array $item): int => $item['student']->id, $lists['honors']));
        $this->assertSame(AcademicRating::Tot, $lists['honor_rating']);
        $this->assertSame([], $lists['retake']);
    }

    public function test_thi_lai_gom_hoc_sinh_chua_dat_kem_mon_duoi_5_va_mon_nhan_xet(): void
    {
        $subjects = [1 => 'Toan', 2 => 'Van', 3 => 'Anh'];
        $comments = [9 => 'GDQP'];

        $rows = [
            $this->row(1, AcademicRating::ChuaDat, '4.2', false, [
                1 => ['average' => '3.0', 'provisional' => false, 'below' => true],
                2 => ['average' => '6.0', 'provisional' => false, 'below' => false],
                3 => ['average' => '4.5', 'provisional' => false, 'below' => true],
            ], [9 => false]),
            $this->row(2, AcademicRating::ChuaDat, '4.8', true, [
                1 => ['average' => '4.0', 'provisional' => true, 'below' => true],
            ]),
            $this->row(3, AcademicRating::Dat, '6.0'),
        ];

        $retake = (new ClassHonorService())->build($rows, $subjects, $comments)['retake'];

        $this->assertCount(2, $retake);
        $this->assertSame(1, $retake[0]['student']->id);
        $this->assertSame(['Toan', 'Anh', 'GDQP'], $retake[0]['subjects']);
        $this->assertFalse($retake[0]['provisional']);
        $this->assertSame(['Toan'], $retake[1]['subjects']);
        $this->assertTrue($retake[1]['provisional']);
    }
}
