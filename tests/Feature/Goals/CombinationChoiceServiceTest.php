<?php

namespace Tests\Feature\Goals;

use App\Enums\ScoreSource;
use App\Models\Combination;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentCombination;
use App\Models\User;
use App\Services\Goals\CombinationChoiceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

/**
 * Chọn, đổi nguồn điểm, bỏ tổ hợp: không trùng, giới hạn số tổ hợp, quyền.
 */
class CombinationChoiceServiceTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $studentUser;

    private Student $student;

    private CombinationChoiceService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new CombinationChoiceService();
        $this->school = School::factory()->create();
        $this->studentUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $this->student = $this->studentFor($this->studentUser, 'HS001');
    }

    private function studentFor(User $user, string $code): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'student_code' => $code,
            'full_name' => "Hoc sinh {$code}",
            'date_of_birth' => '2009-01-01',
        ]);
    }

    private function combination(string $code): Combination
    {
        return Combination::create(['code' => $code, 'name' => "To hop {$code}"]);
    }

    /** @param class-string<Throwable> $class */
    private function assertRaises(string $class, callable $action, string $message): void
    {
        try {
            $action();
        } catch (Throwable $e) {
            $this->assertInstanceOf($class, $e, $message);

            return;
        }

        $this->fail($message);
    }

    public function test_chon_to_hop_moi_luu_nam_hoc_null(): void
    {
        $a00 = $this->combination('A00');

        $choice = $this->service->save($this->studentUser, $this->student, $a00->id, ScoreSource::Year);

        $this->assertSame($this->student->id, $choice->student_id);
        $this->assertSame(ScoreSource::Year, $choice->fresh()->score_source);
        $this->assertNull($choice->academic_year_id);
    }

    public function test_chon_lai_to_hop_thi_doi_nguon_diem_khong_tao_trung(): void
    {
        $a00 = $this->combination('A00');

        $this->service->save($this->studentUser, $this->student, $a00->id, ScoreSource::Year);
        $this->service->save($this->studentUser, $this->student, $a00->id, ScoreSource::Semester1);

        $this->assertSame(1, StudentCombination::query()->count());
        $this->assertSame(ScoreSource::Semester1, StudentCombination::query()->sole()->score_source);
    }

    public function test_to_hop_khong_ton_tai_bi_tu_choi(): void
    {
        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->save($this->studentUser, $this->student, 999999, ScoreSource::Year),
            'To hop khong ton tai bi tu choi',
        );
    }

    public function test_gioi_han_so_to_hop_va_van_doi_duoc_to_hop_da_chon(): void
    {
        $codes = ['A00', 'A01', 'B00', 'C00'];
        $combos = array_map(fn (string $code): Combination => $this->combination($code), $codes);

        foreach (array_slice($combos, 0, 3) as $combo) {
            $this->service->save($this->studentUser, $this->student, $combo->id, ScoreSource::Year);
        }

        $this->assertRaises(
            ValidationException::class,
            fn () => $this->service->save($this->studentUser, $this->student, $combos[3]->id, ScoreSource::Year),
            'To hop thu 4 bi tu choi',
        );

        $this->service->save($this->studentUser, $this->student, $combos[0]->id, ScoreSource::Semester2);

        $this->assertSame(3, StudentCombination::query()->count());
    }

    public function test_chi_chinh_hoc_sinh_moi_duoc_chon_to_hop(): void
    {
        $a00 = $this->combination('A00');
        $others = [
            'phu huynh' => User::factory()->passwordChanged()->guardian()->create(['school_id' => $this->school->id]),
            'admin' => User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]),
            'hoc sinh khac' => User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]),
        ];

        foreach ($others as $who => $user) {
            $this->assertRaises(
                AuthorizationException::class,
                fn () => $this->service->save($user, $this->student, $a00->id, ScoreSource::Year),
                "{$who} khong duoc chon to hop",
            );
        }

        $this->assertSame(0, StudentCombination::query()->count());
    }

    public function test_bo_to_hop_cua_minh(): void
    {
        $choice = $this->service->save($this->studentUser, $this->student, $this->combination('A00')->id, ScoreSource::Year);

        $this->service->remove($this->studentUser, $this->student, $choice);

        $this->assertSame(0, StudentCombination::query()->count());
    }

    public function test_khong_bo_duoc_to_hop_cua_nguoi_khac(): void
    {
        $choice = $this->service->save($this->studentUser, $this->student, $this->combination('A00')->id, ScoreSource::Year);
        $otherUser = User::factory()->passwordChanged()->student()->create(['school_id' => $this->school->id]);
        $other = $this->studentFor($otherUser, 'HS002');

        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->remove($otherUser, $other, $choice),
            'Lua chon cua hoc sinh khac khong duoc bo',
        );
        $this->assertRaises(
            AuthorizationException::class,
            fn () => $this->service->remove($otherUser, $this->student, $choice),
            'Nguoi khac khong duoc bo to hop cua minh',
        );

        $this->assertSame(1, StudentCombination::query()->count());
    }
}