<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Services\Accounts\AccountService;

class StudentPasswordController extends Controller
{
    public function __invoke(Request $request, Student $student, AccountService $accounts)
    {
        abort_unless($student->school_id === $request->user()->school_id && $student->user !== null, 404);

        // who: hs (mặc định), ph hoặc ca-hai
        $who = $request->input('who', 'hs');
        $targets = array_filter(match ($who) {
            'ph' => [$student->parentUser],
            'ca-hai' => [$student->user, $student->parentUser],
            default => [$student->user],
        });
        abort_if($targets === [], 404);

        $credentials = DB::transaction(fn () => array_values(array_map(
            fn ($user) => $accounts->resetPassword($request->user(), $user), $targets,
        )));

        return back()->with('status', 'Đã cấp lại mật khẩu cho tài khoản của '.$student->full_name.'.')
            ->with('credentials', $credentials);
    }
}
