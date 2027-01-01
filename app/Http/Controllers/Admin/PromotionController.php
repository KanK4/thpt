<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Enums\LeaveStatus;
use App\Enums\StudentStatus;
use App\Models\ClassStudent;
use App\Models\SchoolClass;
use App\Models\LeaveRequest;
use App\Models\Student;
use Illuminate\Support\Facades\Gate;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $classes = $this->classes($request);
        $from = $classes->firstWhere('id', (int) $request->query('tu'));
        $students = $from ? Student::query()->where('status', StudentStatus::Active->value)
            ->whereIn('id', ClassStudent::query()->where('class_id', $from->id)->whereNull('left_at')->select('student_id'))
            ->orderBy('full_name')->get() : collect();
        $targets = $from ? $classes->filter(fn ($c) => $c->grade_level == $from->grade_level + 1
            && $c->academicYear->start_date->gt($from->academicYear->start_date)) : collect();

        return view('admin.promotion', compact('classes', 'from', 'students', 'targets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['from' => 'required|integer', 'to' => 'required|string',
            'students' => 'required|array', 'students.*' => 'integer'], ['required' => 'Hãy chọn lớp đích và ít nhất một học sinh.']);
        $classes = $this->classes($request);
        $from = $classes->firstWhere('id', (int) $data['from']) ?? abort(404);
        $ids = ClassStudent::query()->where('class_id', $from->id)->whereNull('left_at')
            ->whereIn('student_id', $data['students'])->pluck('student_id');
        $students = Student::query()->whereIn('id', $ids)->where('status', StudentStatus::Active->value)->get();

        if ($data['to'] === 'tot-nghiep') {
            if ($from->grade_level != 12) {
                throw ValidationException::withMessages(['to' => 'Chỉ khối 12 mới tốt nghiệp.']);
            }
            DB::transaction(function () use ($students): void {
                Student::query()->whereIn('id', $students->pluck('id'))->update(['status' => StudentStatus::Graduated->value]);
                // Học sinh đã ra trường thì đơn xin nghỉ đang chờ không còn ý nghĩa.
                LeaveRequest::query()->whereIn('student_id', $students->pluck('id'))
                    ->where('status', LeaveStatus::Pending->value)->update(['status' => LeaveStatus::Cancelled->value]);
            });
            $done = $students->count();
            $name = 'tốt nghiệp';
        } else {
            $to = $classes->firstWhere('id', (int) $data['to']) ?? abort(404);
            if ($to->grade_level != $from->grade_level + 1 || ! $to->academicYear->start_date->gt($from->academicYear->start_date)) {
                throw ValidationException::withMessages(['to' => 'Lớp đích phải thuộc khối trên, ở năm học sau.']);
            }
            $done = DB::transaction(function () use ($students, $to) {
                $n = 0;
                foreach ($students as $s) {
                    $row = ClassStudent::query()->firstOrCreate(
                        ['student_id' => $s->id, 'academic_year_id' => $to->academic_year_id],
                        ['class_id' => $to->id, 'joined_at' => $to->academicYear->start_date]);
                    $n += (int) $row->wasRecentlyCreated;
                }

                return $n;
            });
            $name = 'lớp '.$to->name;
        }
        $this->log($request, ActivityAction::ClassChanged, 'class', $from->id, ['to' => $name, 'students' => $students->pluck('id')->all()]);

        return redirect()->route('admin.promotion.index', ['tu' => $from->id])
            ->with('status', "Đã chuyển {$done} học sinh sang {$name}. Em đã có lớp ở năm mới được bỏ qua.");
    }

    private function classes(Request $request)
    {
        Gate::authorize('manageClasses', $request->user()->school);

        return SchoolClass::query()->where('school_id', $request->user()->school_id)->with('academicYear')->orderBy('name')->get();
    }

    private function log(Request $r, ActivityAction $a, string $type, int $id, array $d): void
    {
        ActivityLog::query()->create(['school_id' => $r->user()->school_id, 'user_id' => $r->user()->id,
            'action' => $a->value, 'subject_type' => $type, 'subject_id' => $id, 'ip_address' => $r->ip(), 'details' => $d]);
    }
}
