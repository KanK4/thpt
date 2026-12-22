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

        return back()->with('status', 'Đã cấp lại mật khẩu cho '.$student->full_name.'.')
            ->with('credentials', [$accounts->resetPassword($request->user(), $student->user)]);
    }
}
