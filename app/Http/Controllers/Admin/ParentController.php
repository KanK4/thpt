<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreParentRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\Accounts\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Danh sách phụ huynh (theo học sinh) và thêm tài khoản phụ huynh còn thiếu. Nghiệp vụ ở AccountService. */
final class ParentController extends Controller
{
    public function __construct(private readonly AccountService $accounts) {}

    public function index(Request $request): View
    {
        $schoolId = $request->user()->school_id;
        $q = trim((string) $request->query('q', ''));
        $filter = $request->query('loc') === 'thieu' ? 'thieu' : 'tat-ca';

        $students = Student::query()
            ->where('school_id', $schoolId)
            ->with('parentUser')
            ->when($filter === 'thieu', fn ($query) => $query->whereNull('parent_user_id'))
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('student_code', 'like', $like));
            })
            ->orderBy('student_code')
            ->paginate(25)
            ->withQueryString();

        $total = Student::query()->where('school_id', $schoolId)->count();
        $missing = Student::query()->where('school_id', $schoolId)->whereNull('parent_user_id')->count();

        return view('admin.parents.index', [
            'students' => $students,
            'shared' => Student::query()->where('school_id', $schoolId)->whereNotNull('parent_user_id')
                ->groupBy('parent_user_id')->havingRaw('count(*) > 1')->pluck('parent_user_id')->flip(),
            'q' => $q,
            'filter' => $filter,
            'total' => $total,
            'missing' => $missing,
            'prefill' => (string) $request->query('ma', ''),
        ]);
    }

    public function store(StoreParentRequest $request): RedirectResponse
    {
        $credential = $this->accounts->createParent(
            $request->user(),
            $request->user()->school,
            $request->validated('student_code'),
            $request->validated('full_name'),
        );

        return redirect()->route('admin.parents.index')
            ->with('status', 'Đã tạo tài khoản phụ huynh '.$credential['username'].'.')
            ->with('credentials', [$credential]);
    }

    public function link(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'link_code' => ['required', 'string', 'max:30'],
            'link_parent' => ['required', 'string', 'max:50'],
        ]);
        $this->accounts->linkParent($request->user(), $request->user()->school, $data['link_code'], $data['link_parent']);

        return redirect()->route('admin.parents.index')->with('status', 'Đã gắn học sinh '.$data['link_code'].' vào tài khoản '.$data['link_parent'].'.');
    }

    public function unlink(Request $request, Student $student): RedirectResponse
    {
        $this->accounts->unlinkParent($request->user(), $request->user()->school, $student);

        return back()->with('status', 'Đã gỡ liên kết phụ huynh của học sinh '.$student->student_code.'.');
    }

    public function resetPassword(Request $request, Student $student): RedirectResponse
    {
        $user = $this->parentOf($request, $student);

        return back()
            ->with('status', 'Đã cấp lại mật khẩu cho '.$user->username.'.')
            ->with('credentials', [$this->accounts->resetPassword($request->user(), $user)]);
    }

    public function toggle(Request $request, Student $student): RedirectResponse
    {
        $user = $this->parentOf($request, $student);
        $active = ! $user->is_active;
        $this->accounts->setActive($request->user(), $user, $active);

        return back()->with('status', ($active ? 'Đã mở lại tài khoản ' : 'Đã tạm khóa tài khoản ').$user->username.'.');
    }

    private function parentOf(Request $request, Student $student): User
    {
        abort_unless($student->school_id === $request->user()->school_id && $student->parentUser !== null, 404);

        return $student->parentUser;
    }
}
