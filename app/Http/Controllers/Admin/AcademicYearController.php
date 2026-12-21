<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Năm học và học kỳ: tạo năm mới, đặt năm hiện tại, sửa ngày học kỳ. */
final class AcademicYearController extends Controller
{
    public function index(Request $request): View
    {
        $school = $this->school($request);

        return view('admin.years.index', [
            'years' => AcademicYear::query()->where('school_id', $school->id)
                ->with(['semesters' => fn ($q) => $q->orderBy('number')])->withCount('classes')
                ->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'name' => ['required', 'regex:/^\d{4}-\d{4}$/', Rule::unique('academic_years')->where('school_id', $school->id)],
            'hk1_start' => ['required', 'date'],
            'hk1_end' => ['required', 'date', 'after:hk1_start'],
            'hk2_start' => ['required', 'date', 'after:hk1_end'],
            'hk2_end' => ['required', 'date', 'after:hk2_start'],
        ], [
            'name.regex' => 'Tên năm học có dạng 2027-2028.',
            'name.unique' => 'Năm học này đã có.',
            'required' => 'Hãy nhập đủ tên năm học và bốn ngày.',
            'after' => 'Các ngày phải theo thứ tự: đầu kỳ 1, cuối kỳ 1, đầu kỳ 2, cuối kỳ 2.',
        ]);

        [$from, $to] = array_map('intval', explode('-', $data['name']));
        if ($to !== $from + 1) {
            throw ValidationException::withMessages(['name' => 'Hai năm trong tên phải liền nhau.']);
        }
        $this->assertNoOverlap($school->id, $data['hk1_start'], $data['hk2_end']);

        DB::transaction(function () use ($request, $school, $data) {
            $year = AcademicYear::query()->create([
                'school_id' => $school->id, 'name' => $data['name'],
                'start_date' => $data['hk1_start'], 'end_date' => $data['hk2_end'], 'is_current' => false,
            ]);
            foreach ([1, 2] as $n) {
                Semester::query()->create([
                    'school_id' => $school->id, 'academic_year_id' => $year->id, 'number' => $n,
                    'start_date' => $data["hk{$n}_start"], 'end_date' => $data["hk{$n}_end"],
                ]);
            }
            $this->log($request, ActivityAction::YearCreated, $year->id, ['year' => $year->name]);
        });

        return $this->back("Đã tạo năm học {$data['name']}.");
    }

    public function setCurrent(Request $request, int $year): RedirectResponse
    {
        $school = $this->school($request);
        $year = AcademicYear::query()->where('school_id', $school->id)->findOrFail($year);

        DB::transaction(function () use ($request, $school, $year) {
            AcademicYear::query()->where('school_id', $school->id)->update(['is_current' => false]);
            $year->update(['is_current' => true]);
            $this->log($request, ActivityAction::YearSetCurrent, $year->id, ['year' => $year->name]);
        });

        return $this->back("Năm học hiện tại: {$year->name}.");
    }

    public function updateSemester(Request $request, int $semester): RedirectResponse
    {
        $school = $this->school($request);
        $semester = Semester::query()->where('school_id', $school->id)->with('academicYear')->findOrFail($semester);
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ], ['required' => 'Hãy nhập đủ hai ngày.', 'after' => 'Ngày kết thúc phải sau ngày bắt đầu.']);

        $other = Semester::query()->where('academic_year_id', $semester->academic_year_id)->whereKeyNot($semester->id)->first();
        if ($other && ($semester->number === 1
            ? Carbon::parse($data['end_date'])->gte($other->start_date)
            : Carbon::parse($data['start_date'])->lte($other->end_date))) {
            throw ValidationException::withMessages(['start_date' => 'Hai học kỳ không được chồng ngày.']);
        }
        $start = $semester->number === 1 || ! $other ? $data['start_date'] : $other->start_date->toDateString();
        $end = $semester->number === 2 || ! $other ? $data['end_date'] : $other->end_date->toDateString();
        $this->assertNoOverlap($school->id, $start, $end, $semester->academic_year_id);

        DB::transaction(function () use ($request, $semester, $data, $start, $end) {
            $semester->update($data);
            $semester->academicYear->update(['start_date' => $start, 'end_date' => $end]);
            $this->log($request, ActivityAction::SemesterDatesChanged, $semester->id, ['year' => $semester->academicYear->name, 'number' => $semester->number]);
        });

        return $this->back('Đã lưu ngày học kỳ.');
    }

    private function school(Request $request)
    {
        $school = $request->user()->school;
        Gate::authorize('manageYears', $school);

        return $school;
    }

    private function assertNoOverlap(int $schoolId, string $start, string $end, ?int $except = null): void
    {
        $hit = AcademicYear::query()->where('school_id', $schoolId)
            ->when($except, fn ($q) => $q->whereKeyNot($except))
            ->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->first();
        if ($hit) {
            throw ValidationException::withMessages(['start_date' => "Ngày bị chồng với năm học {$hit->name}."]);
        }
    }

    private function log(Request $request, ActivityAction $action, int $id, array $details): void
    {
        ActivityLog::query()->create([
            'school_id' => $request->user()->school_id, 'user_id' => $request->user()->id,
            'action' => $action->value, 'subject_type' => 'academic_year', 'subject_id' => $id,
            'ip_address' => $request->ip(), 'details' => $details,
        ]);
    }

    private function back(string $message): RedirectResponse
    {
        return redirect()->route('admin.years.index')->with('status', $message);
    }
}
