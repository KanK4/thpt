<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoRouteRemovedTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_demo_khong_con_ton_tai(): void
    {
        $this->get('/demo/tong-quan')->assertNotFound();
    }

    public function test_menu_tong_quan_tro_toi_route_that_cua_hoc_sinh(): void
    {
        $school = School::factory()->create();
        $user = User::factory()->passwordChanged()->student()->create(['school_id' => $school->id]);
        $student = Student::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'student_code' => 'HS001',
            'full_name' => 'Hoc sinh HS001',
            'date_of_birth' => '2009-01-01',
        ]);

        $url = route('student.dashboard', $student);

        $response = $this->actingAs($user)->get($url)->assertOk();

        // Blade có thể để nhiều dấu cách giữa các thuộc tính, nên dùng \s+ thay vì một dấu cách.
        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote($url, '/').'"\s+aria-current="page"/',
            $response->getContent(),
        );
    }
}