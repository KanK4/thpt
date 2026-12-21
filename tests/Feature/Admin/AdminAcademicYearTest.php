<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Việc 9: năm học và học kỳ. */
class AdminAcademicYearTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = ['name' => '2027-2028', 'hk1_start' => '2027-09-05', 'hk1_end' => '2028-01-15', 'hk2_start' => '2028-01-16', 'hk2_end' => '2028-05-31'];

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->school = School::factory()->create();
        $this->admin = User::factory()->passwordChanged()->admin()->create(['school_id' => $this->school->id]);
    }

    public function test_create_year_then_set_current(): void
    {
        $old = AcademicYear::forceCreate(['school_id' => $this->school->id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true]);

        $this->actingAs($this->admin)->post(route('admin.years.store'), self::DATA)->assertSessionHasNoErrors();
        $new = AcademicYear::query()->where('name', '2027-2028')->firstOrFail();
        $this->assertSame(2, $new->semesters()->count());
        $this->assertTrue($old->fresh()->is_current);

        $this->post(route('admin.years.current', $new->id));
        $this->assertTrue($new->fresh()->is_current);
        $this->assertFalse($old->fresh()->is_current);
        $this->get(route('admin.years.index'))->assertOk()->assertSee('2027-2028');
    }

    public function test_bad_name_order_and_overlap_are_rejected(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('admin.years.store'), ['name' => '2027-2029'] + self::DATA)->assertSessionHasErrors('name');
        $this->post(route('admin.years.store'), ['hk2_start' => '2027-12-01'] + self::DATA)->assertSessionHasErrors('hk2_start');
        $this->post(route('admin.years.store'), self::DATA)->assertSessionHasNoErrors();
        $this->post(route('admin.years.store'), ['name' => '2028-2029'] + self::DATA)->assertSessionHasErrors('start_date');
        $this->assertSame(1, AcademicYear::query()->count());

        $first = Semester::query()->where('number', 1)->firstOrFail();
        $this->post(route('admin.years.semester', $first->id), ['start_date' => '2027-09-05', 'end_date' => '2028-02-01'])->assertSessionHasErrors('start_date');
    }

    public function test_other_school_and_non_admin_are_blocked(): void
    {
        $other = School::factory()->create();
        $year = AcademicYear::forceCreate(['school_id' => $other->id, 'name' => '2026-2027', 'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => false]);

        $this->actingAs($this->admin)->post(route('admin.years.current', $year->id))->assertNotFound();
        $teacher = User::factory()->passwordChanged()->teacher()->create(['school_id' => $this->school->id]);
        $this->actingAs($teacher)->get(route('admin.years.index'))->assertForbidden();
    }
}
