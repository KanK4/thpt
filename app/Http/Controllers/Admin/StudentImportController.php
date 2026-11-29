<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadStudentImportRequest;
use App\Models\User;
use App\Services\Imports\StudentImportParser;
use App\Services\Imports\StudentImportValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Tải lên và xem trước danh sách học sinh (CHƯA ghi CSDL). Vai trò do route (EnsureRole), quyền theo trường do
 * SchoolPolicy::importStudents. Tệp giữ ở đĩa private, session chỉ giữ mã uuid; xác nhận (nhóm 5) đọc lại tệp này.
 */
final class StudentImportController extends Controller
{
    private const SESSION_KEY = 'student_import_token';

    private const DIR = 'imports/students';

    public function __construct(
        private readonly StudentImportParser $parser,
        private readonly StudentImportValidator $validator,
    ) {}

    public function create(Request $request): View
    {
        Gate::authorize('importStudents', $request->user()->school);

        return view('admin.students.import', ['report' => null]);
    }

    public function store(UploadStudentImportRequest $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('importStudents', $user->school);

        // Đọc thử trước khi lưu: tệp hỏng (thiếu cột, quá dòng, sai mã hóa) ném ValidationException khóa "file".
        $this->parser->parse($request->file('file')->getRealPath());

        $this->discard($request);

        $token = (string) Str::uuid();
        Storage::disk('local')->putFileAs(self::DIR, $request->file('file'), basename($this->fileName($user, $token)));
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

        return view('admin.students.import', ['report' => $report]);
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