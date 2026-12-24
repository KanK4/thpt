<?php

namespace Tests\Feature\Admin;

use App\Models\AcademicYear;
use App\Models\ClassStudent;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Score;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Ai\AiClient;
use App\Services\Ai\FakeAiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAnalysisTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private Semester $semester;

    private SchoolClass $class;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create();
        $year = AcademicYear::forceCreate([
            'school_id' => $this->school->id, 'name' => '2026-2027',
            'start_date' => '2026-09-05', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);
        $this->semester = Semester::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id, 'number' => 1,
            'start_date' => '2026-09-05', 'end_date' => '2027-01-15',
        ]);
        $this->admin = User::factory()->admin()->create(['school_id' => $this->school->id]);
        $this->teacher = User::factory()->teacher()->create(['school_id' => $this->school->id]);
        $teacher = Teacher::create([
            'school_id' => $this->school->id, 'user_id' => $this->teacher->id,
            'teacher_code' => 'GV001', 'full_name' => 'Giao vien',
        ]);
        $this->class = SchoolClass::forceCreate([
            'school_id' => $this->school->id, 'academic_year_id' => $year->id,
            'name' => '12A1', 'grade_level' => 12, 'homeroom_teacher_id' => $teacher->id,
        ]);
        $student = Student::create([
            'school_id' => $this->school->id, 'student_code' => 'HS001',
            'full_name' => 'Nguyen Bi Mat', 'date_of_birth' => '2009-01-01',
        ]);
        ClassStudent::create(['class_id' => $this->class->id, 'student_id' => $student->id, 'academic_year_id' => $year->id]);
        $subject = Subject::forceCreate(['school_id' => $this->school->id, 'name' => 'Toan hoc', 'code' => 'TOAN', 'type' => \App\Enums\SubjectType::Scored]);
        Score::forceCreate([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'subject_id' => $subject->id,
            'semester_id' => $this->semester->id, 'type' => \App\Enums\ScoreType::Final, 'seq' => 1, 'value' => 4, 'status' => 'published', 'score_date' => '2026-12-01', 'published_at' => now(),
        ]);
    }

    private function enableAi(FakeAiClient $fake): void
    {
        Setting::create(['school_id' => $this->school->id, 'setting_key' => config('ai.enabled_key'), 'setting_value' => '1']);
        $this->app->instance(AiClient::class, $fake);
    }

    public function test_quan_tri_xem_duoc_so_lieu(): void
    {
        $this->actingAs($this->admin)->get('/quan-tri/phan-tich')
            ->assertOk()->assertSee('Toan hoc')->assertSee('12A1')->assertSee('4,0');
        $this->actingAs($this->admin)->get('/quan-tri/phan-tich?grade=10')->assertOk()->assertSee('Chưa có lớp hoặc học sinh');
    }

    public function test_giao_vien_khong_xem_duoc(): void
    {
        $this->actingAs($this->teacher)->get('/quan-tri/phan-tich')->assertForbidden();
    }

    public function test_ai_tom_tat_khong_gui_ten_hoc_sinh(): void
    {
        $fake = new FakeAiClient('Nhan xet tu AI');
        $this->enableAi($fake);

        $this->actingAs($this->admin)->post('/quan-tri/phan-tich/tom-tat')->assertSessionHas('ai_summary', 'Nhan xet tu AI');
        $this->actingAs($this->teacher)->post("/giao-vien/lop-chu-nhiem/{$this->class->id}/tom-tat-ai")
            ->assertSessionHas('ai_summary', 'Nhan xet tu AI');

        $this->assertCount(2, $fake->calls);
        foreach ($fake->calls as $call) {
            $this->assertStringNotContainsString('Bi Mat', $call['messages'][0]->content);
            $this->assertStringNotContainsString('HS001', $call['messages'][0]->content);
        }
    }

    public function test_ai_tat_thi_bao_loi(): void
    {
        $this->actingAs($this->admin)->post('/quan-tri/phan-tich/tom-tat')->assertSessionHasErrors('ai');
    }

    public function test_giao_vien_khong_chu_nhiem_bi_chan(): void
    {
        $other = User::factory()->teacher()->create(['school_id' => $this->school->id]);

        $this->actingAs($other)->post("/giao-vien/lop-chu-nhiem/{$this->class->id}/tom-tat-ai")->assertForbidden();
    }
}
