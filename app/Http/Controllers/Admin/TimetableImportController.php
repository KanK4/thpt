<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Services\Imports\ImportTemplateBuilder;
use App\Services\Imports\SpreadsheetCsvConverter;
use App\Services\Scores\SemesterResolver;
use App\Services\Timetable\TimetableCsvImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Nhập thời khóa biểu lớp từ CSV: tải lên và xem trước (chưa ghi), rồi xác nhận ghi.
 * Bản xem trước chỉ giữ trong bộ nhớ đệm theo người dùng và mã ngẫu nhiên, hết hạn sau vài phút.
 */
final class TimetableImportController extends Controller
{
    public function __construct(
        private readonly TimetableCsvImporter $importer,
        private readonly SemesterResolver $resolver,
    ) {}

    public function create(Request $request): View
    {
        $school = $request->user()->school;
        Gate::authorize('manageTimetable', $school);

        return view('admin.timetable.import', [
            'semesters' => $this->resolver->forSchool($school->id),
            'preview' => null,
            'maxKb' => (int) config('import.timetable.max_file_kb', 1024),
        ]);
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $school = $user->school;
        Gate::authorize('manageTimetable', $school);

        $maxKb = (int) config('import.timetable.max_file_kb', 1024);
        $data = $request->validate([
            'hk' => ['required', 'integer'],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:'.$maxKb],
        ], [
            'file.required' => 'Hãy chọn tệp Excel hoặc CSV.',
            'file.mimes' => 'Chỉ nhận tệp .xlsx, .csv hoặc .txt.',
            'file.max' => "Tệp tối đa {$maxKb} KB.",
        ]);

        $semester = Semester::query()->where('school_id', $school->id)->findOrFail($data['hk']);
        $content = app(SpreadsheetCsvConverter::class)->contentOf($request->file('file'), (int) config('import.timetable.max_rows', 3000));

        if (! mb_check_encoding($content, 'UTF-8')) {
            return back()->withErrors(['file' => 'Tệp phải lưu dạng UTF-8 (trong Excel chọn "CSV UTF-8").']);
        }

        $report = $this->importer->preview($content, $school, $semester);
        $token = null;

        if ($report['errors'] === [] && $report['rows'] !== []) {
            $token = (string) Str::uuid();
            Cache::put($this->key($user->id, $token), ['semester_id' => $semester->id, 'rows' => $report['rows']], now()->addMinutes((int) config('import.timetable.preview_ttl_minutes', 30)));
        }

        return view('admin.timetable.import', [
            'semesters' => $this->resolver->forSchool($school->id),
            'preview' => $report + ['semester' => $semester, 'token' => $token],
            'maxKb' => $maxKb,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        $school = $user->school;
        $token = (string) $request->validate(['token' => ['required', 'string', 'max:64']])['token'];

        $stored = Cache::pull($this->key($user->id, $token));
        if (! is_array($stored)) {
            return redirect()->route('admin.timetable.classes.import')->withErrors(['file' => 'Bản xem trước đã hết hạn. Hãy tải tệp lên lại.']);
        }

        $semester = Semester::query()->where('school_id', $school->id)->findOrFail($stored['semester_id']);
        $count = $this->importer->apply($user, $school, $semester, $stored['rows']);

        return redirect()->route('admin.timetable.classes.index', ['hk' => $semester->id])
            ->with('status', "Đã nhập {$count} tiết vào học kỳ {$semester->number}.");
    }

    /** Tệp Excel mẫu có ô chọn lớp, thứ, tiết, môn, giáo viên, phòng lấy từ dữ liệu thật của trường. */
    public function templateXlsx(Request $request, ImportTemplateBuilder $builder): StreamedResponse
    {
        Gate::authorize('manageTimetable', $request->user()->school);
        $book = $builder->timetable($request->user()->school);

        return response()->streamDownload(
            fn () => $builder->write($book),
            'mau-thoi-khoa-bieu-lop.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function template(Request $request): StreamedResponse
    {
        Gate::authorize('manageTimetable', $request->user()->school);

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, TimetableCsvImporter::HEADER);
            fputcsv($out, ['12A1', '2', '1', 'TOAN', '0123', 'P101']);
            fputcsv($out, ['12A1', '2', '2', 'VAN', '0124', 'P101']);
            fputcsv($out, ['12A1', 'CN', '1', 'GDTC', '0125', '']);
            fclose($out);
        }, 'mau-thoi-khoa-bieu-lop.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function key(int $userId, string $token): string
    {
        return "timetable-import:{$userId}:{$token}";
    }
}
