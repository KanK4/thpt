<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\PasswordChangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PasswordChangeSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_doi_mat_khau_thi_dang_xuat_thiet_bi_khac(): void
    {
        $user = User::factory()->passwordChanged()->create();
        $other = User::factory()->passwordChanged()->create();

        foreach (['phien-nay' => $user, 'may-khac' => $user, 'nguoi-khac' => $other] as $id => $owner) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        }

        app(PasswordChangeService::class)->change($user, 'mat-khau-moi-123', 'phien-nay');

        $this->assertEqualsCanonicalizing(['phien-nay', 'nguoi-khac'], DB::table('sessions')->pluck('id')->all());
    }
}
