<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudentRequest;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Imports\StudentImportRow;
use App\Services\Imports\StudentImportService;
use App\Services\Students\StudentAdminService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Danh sách học sinh và thao tác trên từng em. Controller mỏng: nghiệp vụ ở các dịch vụ. */
final class StudentController extends Controller
{
    public function __construct(private readonly StudentAdminService $students) {}

    public function index(Request $request): View
    {
        [$year, $classes] = $this->context($request);
        $filters = $this->filters($request);
        $schoolId = $request->user()->school_id;

        $counts = Student::query()->where('school_id', $schoolId)
            ->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');
        $total = (int) $counts->sum();
        $active = (int) ($counts[StudentStatus::Active->value] ?? 0);

        return view('admin.students.index', [
            'year' => $year,
            'classes' => $classes,
            'students' => $this->query($schoolId, $year, $filters)->with('user')->paginate(25)->withQueryString(),
            'filters' => $filters,
            'total' => $total,
            'active' => $active,
            'left' => $total - $active,
        ]);
    }

    public function store(StudentRequest $request, StudentImportService $import): RedirectResponse
    {
        [, $classes] = $this->context($request);
        $data = $request->validated();
        $class = $classes->firstWhere('id', (int) $data['class_id']);

        if ($class === null) {
            throw ValidationException::withMessages(['class_id' => 'Lớp không có trong năm học hiện tại.']);
        }

        $created = $import->addOne($request->user(), $request->user()->school, new StudentImportRow(
            1, $data['student_code'], $data['full_name'], $data['date_of_birth'],
            $data['gender'] ?? null, $data['phone'] ?? null, $class->name, [],
            $data['parent_name'] ?? null, $data['parent_phone'] ?? null, $data['address'] ?? null,
        ));

        return redirect()->route('admin.students.manage.index')
            ->with('status', "Đã thêm học sinh {$created['full_name']} vào lớp {$created['class_name']}.")
            ->with('credentials', [
                ['label' => 'Học sinh', 'full_name' => $created['full_name'], 'username' => $created['student_username'], 'password' => $created['student_password']],
                ['label' => 'Phụ huynh', 'full_name' => $data['parent_name'] ?? 'Phụ huynh '.$created['full_name'], 'username' => $created['parent_username'], 'password' => $created['parent_password']],
            ]);
    }

    public function edit(Request $request, Student $student): View
    {
        $this->ownSchool($request, $student);
        [$year, $classes] = $this->context($request);
        $student->load(['user', 'parentUser', 'classStudents.schoolClass', 'classStudents.academicYear']);

        return view('admin.students.edit', [
            'student' => $student,
            'year' => $year,
            'classes' => $classes,
            'history' => $student->classStudents->sortByDesc('academic_year_id'),
        ]);
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $this->ownSchool($request, $student);
        $data = $request->validated() + ['gender' => null, 'phone' => null];
        $changed = $this->students->update($request->user(), $student, $data);

        return redirect()->route('admin.students.manage.edit', $student)
            ->with('status', $changed ? 'Đã lưu thông tin học sinh.' : 'Không có thông tin nào thay đổi.');
    }

    public function withdraw(Request $request, Student $student): RedirectResponse
    {
        $this->ownSchool($request, $student);
        $status = StudentStatus::tryFrom((string) $request->input('status'));

        if ($status === null) {
            throw ValidationException::withMessages(['status' => 'Hãy chọn "Chuyển trường" hoặc "Thôi học".']);
        }

        $this->students->withdraw($request->user(), $student, $status);

        return redirect()->route('admin.students.manage.edit', $student)
            ->with('status', 'Đã chuyển '.$student->full_name.' sang trạng thái "'.$status->label().'" và khóa tài khoản.');
    }

    public function restore(Request $request, Student $student): RedirectResponse
    {
        $this->ownSchool($request, $student);
        $classId = $request->filled('class_id') ? $request->integer('class_id') : null;
        $this->students->restore($request->user(), $student, $classId);

        return redirect()->route('admin.students.manage.edit', $student)
            ->with('status', $student->full_name.' đã đi học lại, tài khoản đã được mở.');
    }

    public function export(Request $request): StreamedResponse
    {
        [$year] = $this->context($request);
        $rows = $this->query($request->user()->school_id, $year, $this->filters($request))->get();

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['ma_hoc_sinh', 'ho_ten', 'ngay_sinh', 'gioi_tinh', 'so_dien_thoai', 'lop', 'trang_thai'], ',', '"', '');

            foreach ($rows as $student) {
                fputcsv($out, [
                    $this->safeCell($student->student_code),
                    $this->safeCell($student->full_name),
                    $student->date_of_birth->format('d/m/Y'),
                    $student->gender,
                    // Số điện thoại đúng định dạng được giữ nguyên, kể cả bắt đầu bằng "+".
                    preg_match('/^[0-9+ .\-]*$/', (string) $student->phone) ? $student->phone : $this->safeCell($student->phone),
                    $this->safeCell($student->classStudents->first()?->schoolClass?->name),
                    $student->status->label(),
                ], ',', '"', '');
            }

            fclose($out);
        }, 'danh-sach-hoc-sinh.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Chặn chèn công thức khi mở tệp bằng Excel. */
    private function safeCell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /** @return array{q: string, lop: int, tt: string} */
    private function filters(Request $request): array
    {
        $status = (string) $request->query('tt', StudentStatus::Active->value);

        return [
            'q' => trim((string) $request->query('q', '')),
            'lop' => $request->integer('lop'),
            'tt' => $status === 'tat-ca' || StudentStatus::tryFrom($status) !== null ? $status : StudentStatus::Active->value,
        ];
    }

    /**
     * Cùng một bộ lọc cho trang danh sách và tệp CSV.
     *
     * @param array{q: string, lop: int, tt: string} $filters
     * @return Builder<Student>
     */
    private function query(int $schoolId, ?AcademicYear $year, array $filters): Builder
    {
        return Student::query()
            ->where('school_id', $schoolId)
            ->with(['classStudents' => fn ($q) => $q->where('academic_year_id', $year?->id)->with('schoolClass')])
            ->when($filters['tt'] !== 'tat-ca', fn ($q) => $q->where('status', $filters['tt']))
            ->when($filters['lop'] > 0, fn ($q) => $q->whereHas('classStudents', fn ($c) => $c->where('class_id', $filters['lop'])))
            ->when($filters['q'] !== '', function ($query) use ($filters): void {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';
                $query->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('student_code', 'like', $like));
            })
            ->orderBy('student_code');
    }

    /** @return array{0: ?AcademicYear, 1: Collection<int, SchoolClass>} */
    private function context(Request $request): array
    {
        $school = $request->user()->school;
        Gate::authorize('manageAccounts', $school);

        $year = AcademicYear::query()->where('school_id', $school->id)->where('is_current', true)->first();
        $classes = $year === null ? collect() : SchoolClass::query()
            ->where('school_id', $school->id)->where('academic_year_id', $year->id)
            ->orderBy('grade_level')->orderBy('name')->get();

        return [$year, $classes];
    }

    private function ownSchool(Request $request, Student $student): void
    {
        abort_unless($student->school_id === $request->user()->school_id, 404);
    }
}
