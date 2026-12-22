<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadStudentImportRequest;
use App\Models\User;
use App\Services\Imports\ImportTemplateBuilder;
use App\Services\Imports\SpreadsheetCsvConverter;
use App\Services\Imports\StudentImportParser;
use App\Services\Imports\StudentImportService;
use App\Services\Imports\StudentImportValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Nhập danh sách học sinh từ CSV: tải lên, xem trước (chưa ghi CSDL), xác nhận ghi, trang kết quả, tải CSV mật khẩu.
 * Vai trò do route (EnsureRole), quyền theo trường do SchoolPolicy::importStudents. Tệp giữ ở đĩa private,
 * session chỉ giữ mã uuid. Mật khẩu sau khi ghi chỉ nằm trong session (không lưu ở đâu khác) và bị xóa khi tải CSV.
 */
final class StudentImportController extends Controller
{
    private const SESSION_KEY = 'student_import_token';

    private const RESULT_KEY = 'student_import_result';

    private const DIR = 'imports/students';

    public function __construct(
        private readonly StudentImportParser $parser,
        private readonly StudentImportValidator $validator,
    ) {}

    public function create(Request $request): View
    {
        Gate::authorize('importStudents', $request->user()->school);

        $request->session()->forget(self::RESULT_KEY);

        return view('admin.students.import', ['report' => null, 'result' => null]);
    }

    public function store(UploadStudentImportRequest $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('importStudents', $user->school);

        // Tệp Excel (.xlsx) được đổi sang CSV UTF-8; từ đây mọi bước dùng chung một đường CSV.
        $content = app(SpreadsheetCsvConverter::class)->contentOf($request->file('file'), (int) config('import.students.max_rows'));

        // Đọc thử trước khi lưu: tệp hỏng (thiếu cột, quá dòng, sai mã hóa) ném ValidationException khóa "file".
        $probe = tempnam(sys_get_temp_dir(), 'hs');
        try {
            file_put_contents($probe, $content);
            $this->parser->parse($probe);
        } finally {
            @unlink($probe);
        }

        $this->discard($request);

        $token = (string) Str::uuid();
        Storage::disk('local')->put(self::DIR.'/'.basename($this->fileName($user, $token)), $content);
        $request->session()->put(self::SESSION_KEY, $token);

        return redirect()->route('admin.students.import.preview');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('importStudents', $user->school);

        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || ! Str::isUuid($token)) {
            return redirect()->route('admin.students.import.create');
        }

        $disk = Storage::disk('local');
        $name = $this->fileName($user, $token);

        if (! $disk->exists($name)) {
            $this->discard($request);

            return redirect()->route('admin.students.import.create')
                ->withErrors(['file' => 'Tệp đã tải lên không còn nữa, hãy tải lại.']);
        }

        try {
            $rows = $this->parser->parse($disk->path($name));
            $report = $this->validator->validate($user->school_id, $rows);
        } catch (ValidationException $e) {
            $this->discard($request);

            return redirect()->route('admin.students.import.create')->withErrors($e->errors());
        }

        return view('admin.students.import', ['report' => $report, 'result' => null]);
    }

    /** Ghi danh sách: StudentImportService kiểm lại cả tệp trong transaction (tất cả hoặc không gì cả). */
    public function confirm(Request $request, StudentImportService $importer): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('importStudents', $user->school);

        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || ! Str::isUuid($token)) {
            return redirect()->route('admin.students.import.create');
        }

        $disk = Storage::disk('local');
        $name = $this->fileName($user, $token);

        if (! $disk->exists($name)) {
            $this->discard($request);

            return redirect()->route('admin.students.import.create')
                ->withErrors(['file' => 'Tệp đã tải lên không còn nữa, hãy tải lại.']);
        }

        // Băm mật khẩu cho nhiều tài khoản có thể lâu.
        @set_time_limit(600);

        try {
            $rows = $this->parser->parse($disk->path($name));
            $result = $importer->import($user, $user->school, $rows);
        } catch (ValidationException $e) {
            return redirect()->route('admin.students.import.preview')->withErrors($e->errors());
        }

        $this->discard($request);
        $request->session()->put(self::RESULT_KEY, Crypt::encryptString(json_encode($result->credentials, JSON_THROW_ON_ERROR)));

        return redirect()->route('admin.students.import.result');
    }

    public function result(Request $request): View|RedirectResponse
    {
        Gate::authorize('importStudents', $request->user()->school);

        $credentials = $this->credentials($request->session()->get(self::RESULT_KEY));

        if (! is_array($credentials) || $credentials === []) {
            return redirect()->route('admin.students.import.create');
        }

        return view('admin.students.import', ['report' => null, 'result' => $credentials]);
    }

    /** Tải CSV tài khoản và mật khẩu; tải xong là xóa khỏi session, không tải lại được. */
    public function download(Request $request): StreamedResponse|RedirectResponse
    {
        Gate::authorize('importStudents', $request->user()->school);

        $credentials = $this->credentials($request->session()->pull(self::RESULT_KEY));

        if (! is_array($credentials) || $credentials === []) {
            return redirect()->route('admin.students.import.create')
                ->withErrors(['file' => 'Danh sách mật khẩu đã được tải về hoặc đã hết hạn.']);
        }

        $rows = [['ma_hoc_sinh', 'ho_ten', 'lop', 'tai_khoan_hoc_sinh', 'mat_khau_hoc_sinh', 'tai_khoan_phu_huynh', 'mat_khau_phu_huynh']];

        foreach ($credentials as $item) {
            $rows[] = [
                $item['student_code'], $item['full_name'], $item['class_name'],
                $item['student_username'], $item['student_password'],
                $item['parent_username'], $item['parent_password'],
            ];
        }

        return $this->csv('tai-khoan-hoc-sinh-'.now()->format('Ymd-His').'.csv', $rows);
    }

    /** Tệp Excel mẫu có sẵn ô chọn lớp và giới tính, kiểm độ dài khi nhập. */
    public function templateXlsx(Request $request, ImportTemplateBuilder $builder): StreamedResponse
    {
        Gate::authorize('importStudents', $request->user()->school);
        $book = $builder->students($request->user()->school);

        return response()->streamDownload(
            fn () => $builder->write($book),
            'mau-danh-sach-hoc-sinh.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function template(Request $request): StreamedResponse
    {
        Gate::authorize('importStudents', $request->user()->school);

        return $this->csv('mau-danh-sach-hoc-sinh.csv', [
            ['ma_hoc_sinh', 'ho_ten', 'ngay_sinh', 'gioi_tinh', 'so_dien_thoai', 'lop', 'phu_huynh', 'sdt_phu_huynh', 'dia_chi'],
            ['001', 'Nguyễn Văn A', '15/03/2008', 'Nam', '0912345678', '12A1', 'Nguyễn Văn C', '0987654321', 'Việt Trì, Phú Thọ'],
            ['002', 'Trần Thị B', '01/07/2008', 'Nữ', '', '12A1', '', '', ''],
        ]);
    }

    /**
     * @param list<list<string>> $rows
     */
    private function csv(string $fileName, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($out, array_map($this->safeCell(...), $row), ',', '"', '');
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Chống CSV injection: ô bắt đầu bằng = + - @ hoặc tab, xuống dòng thì thêm dấu nháy đơn phía trước. */
    private function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    /**
     * Giải mã danh sách tài khoản đã lưu trong session; trả null nếu không có hoặc hỏng.
     *
     * @return list<array<string, string>>|null
     */
    private function credentials(mixed $payload): ?array
    {
        if (! is_string($payload)) {
            return null;
        }

        try {
            $data = json_decode(Crypt::decryptString($payload), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    private function fileName(User $user, string $token): string
    {
        return self::DIR.'/'.$user->id.'-'.$token.'.csv';
    }

    /** Xóa tệp tạm của lần tải lên trước (nếu có) và quên mã trong session. */
    private function discard(Request $request): void
    {
        $token = $request->session()->pull(self::SESSION_KEY);

        if (is_string($token) && Str::isUuid($token)) {
            Storage::disk('local')->delete($this->fileName($request->user(), $token));
        }
    }
}