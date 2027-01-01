<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\Room;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use App\Models\TimetableEntry;
use App\Services\Scores\SemesterResolver;
use App\Services\Timetable\TimetableAdminService;
use App\Services\Timetable\TimetableConflictException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thời khóa biểu lớp của quản trị: lưới tuần theo lớp và học kỳ, xếp từng tiết, sao chép giữa học kỳ, xuất CSV.
 * Vai trò do route (EnsureRole); quyền theo trường do SchoolPolicy::manageTimetable (service và controller). Mọi mã lấy theo trường.
 */
final class TimetableClassController extends Controller
{
    public function __construct(
        private readonly TimetableAdminService $service,
        private readonly SemesterResolver $resolver,
    ) {}

    public function index(Request $request): View
    {
        $school = $request->user()->school;
        Gate::authorize('manageTimetable', $school);

        $semesters = $this->resolver->forSchool($school->id);
        $semester = $this->resolver->pick($semesters, $request->integer('hk') ?: null);
        $classes = $semester === null ? collect() : $this->classesOf($school, $semester);
        $class = $classes->firstWhere('id', $request->integer('lop')) ?? $classes->first();

        $periods = $this->service->periods($school->id);
        $entries = ($semester && $class) ? $this->service->entries($semester, $class) : collect();

        $slot = null;
        $day = $request->integer('thu');
        $period = $periods->firstWhere('id', $request->integer('tiet'));
        if ($semester && $class && $period && isset(TimetableAdminService::DAYS[$day])) {
            $slot = ['day' => $day, 'period' => $period, 'entry' => $entries->get($day.'-'.$period->id)];
        }

        return view('admin.timetable.classes', [
            'semesters' => $semesters,
            'semester' => $semester,
            'classes' => $classes,
            'class' => $class,
            'periods' => $periods,
            'rooms' => $this->service->rooms($school->id),
            'assignments' => $class ? $this->service->assignments($class) : collect(),
            'entries' => $entries,
            'slot' => $slot,
            'days' => $this->visibleDays($entries),
            'dayNames' => TimetableAdminService::DAYS,
            'total' => $entries->count(),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $user = $request->user();
        [$semester, $class, $period] = $this->resolveSlot($request);

        $data = $request->validate([
            'thu' => ['required', 'integer', 'between:1,7'],
            'assignment_id' => ['required', 'integer'],
            'room_id' => ['nullable', 'integer'],
        ], [
            'assignment_id.required' => 'Hãy chọn môn và giáo viên.',
        ]);

        $assignment = TeachingAssignment::query()->where('class_id', $class->id)->find($data['assignment_id']);
        $room = filled($data['room_id'] ?? null) ? Room::query()->where('school_id', $user->school_id)->find($data['room_id']) : null;
        $back = ['hk' => $semester->id, 'lop' => $class->id, 'thu' => $data['thu'], 'tiet' => $period->id];

        if ($assignment === null || (filled($data['room_id'] ?? null) && $room === null)) {
            return redirect()->route('admin.timetable.classes.index', $back)->withErrors(['slot' => 'Môn hoặc phòng đã chọn không hợp lệ.']);
        }

        try {
            $this->service->setSlot($user, $user->school, $semester, $class, (int) $data['thu'], $period, $assignment, $room);
        } catch (TimetableConflictException|InvalidArgumentException $e) {
            return redirect()->route('admin.timetable.classes.index', $back)->withInput()->withErrors(['slot' => $e->getMessage()]);
        }

        return redirect()->route('admin.timetable.classes.index', ['hk' => $semester->id, 'lop' => $class->id])
            ->with('status', 'Đã lưu tiết '.$period->number.' '.mb_strtolower(TimetableAdminService::DAYS[(int) $data['thu']]).'.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $user = $request->user();
        [$semester, $class, $period] = $this->resolveSlot($request);
        $day = (int) $request->validate(['thu' => ['required', 'integer', 'between:1,7']])['thu'];

        $this->service->clearSlot($user, $user->school, $semester, $class, $day, $period);

        return redirect()->route('admin.timetable.classes.index', ['hk' => $semester->id, 'lop' => $class->id])->with('status', 'Đã bỏ tiết.');
    }

    public function copy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'from' => ['required', 'integer'],
            'to' => ['required', 'integer', 'different:from'],
            'scope' => ['required', 'in:class,all'],
            'lop' => ['nullable', 'integer'],
        ], [
            'to.different' => 'Hãy chọn hai học kỳ khác nhau.',
        ]);

        $from = Semester::query()->where('school_id', $user->school_id)->findOrFail($data['from']);
        $to = Semester::query()->where('school_id', $user->school_id)->findOrFail($data['to']);
        $only = $data['scope'] === 'class' ? SchoolClass::query()->where('school_id', $user->school_id)->findOrFail($data['lop'] ?? 0) : null;

        try {
            $count = $this->service->copy($user, $user->school, $from, $to, $only);
        } catch (InvalidArgumentException|\App\Services\Timetable\TimetableConflictException $e) {
            return back()->withErrors(['copy' => $e->getMessage()]);
        }

        $params = ['hk' => $to->id] + ($only ? ['lop' => $only->id] : []);

        return redirect()->route('admin.timetable.classes.index', $params)->with('status', $count > 0
            ? "Đã sao chép {$count} tiết sang học kỳ {$to->number}. Lớp đã có tiết ở học kỳ đích được giữ nguyên."
            : 'Không có gì để sao chép: các lớp đã có thời khóa biểu ở học kỳ đích hoặc học kỳ nguồn đang trống.');
    }

    public function export(Request $request): StreamedResponse
    {
        $school = $request->user()->school;
        Gate::authorize('manageTimetable', $school);

        $semester = Semester::query()->where('school_id', $school->id)->findOrFail($request->integer('hk'));
        $entries = TimetableEntry::query()
            ->where('semester_id', $semester->id)
            ->with(['schoolClass:id,name', 'subject:id,code', 'teacher:id,teacher_code', 'room:id,name', 'period:id,number'])
            ->get()
            ->sortBy(fn (TimetableEntry $e): string => sprintf('%s|%d|%02d', $e->schoolClass?->name, $e->day_of_week, $e->period?->number))
            ->values();

        return response()->streamDownload(function () use ($entries): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['lop', 'thu', 'tiet', 'mon', 'ma_gv', 'phong']);
            foreach ($entries as $e) {
                fputcsv($out, [$e->schoolClass?->name, $e->day_of_week === 7 ? 'CN' : $e->day_of_week + 1, $e->period?->number, $e->subject?->code, $e->teacher?->teacher_code, $e->room?->name]);
            }
            fclose($out);
        }, "thoi-khoa-bieu-lop-hk{$semester->number}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return \Illuminate\Support\Collection<int, SchoolClass> */
    private function classesOf(School $school, Semester $semester): \Illuminate\Support\Collection
    {
        return SchoolClass::query()->where('school_id', $school->id)->where('academic_year_id', $semester->academic_year_id)
            ->orderBy('grade_level')->orderBy('name')->get();
    }

    /**
     * Ngày hiển thị: thứ Hai đến thứ Sáu luôn có; thứ Bảy và Chủ nhật chỉ hiện khi lớp có tiết.
     *
     * @return list<int>
     */
    private function visibleDays(\Illuminate\Support\Collection $entries): array
    {
        $days = [1, 2, 3, 4, 5];
        foreach ([6, 7] as $extra) {
            if ($entries->contains(fn (TimetableEntry $e): bool => $e->day_of_week === $extra)) {
                $days[] = $extra;
            }
        }

        return $days;
    }

    /** @return array{0: Semester, 1: SchoolClass, 2: Period} */
    private function resolveSlot(Request $request): array
    {
        $schoolId = $request->user()->school_id;
        $ids = $request->validate(['hk' => ['required', 'integer'], 'lop' => ['required', 'integer'], 'tiet' => ['required', 'integer']]);

        return [
            Semester::query()->where('school_id', $schoolId)->findOrFail($ids['hk']),
            SchoolClass::query()->where('school_id', $schoolId)->findOrFail($ids['lop']),
            Period::query()->where('school_id', $schoolId)->findOrFail($ids['tiet']),
        ];
    }
}
