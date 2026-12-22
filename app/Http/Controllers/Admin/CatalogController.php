<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubjectType;
use App\Http\Controllers\Controller;
use App\Models\Period;
use App\Models\Room;
use App\Models\Subject;
use App\Services\Admin\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Danh mục của trường: môn học, tiết học, phòng học. Controller mỏng: nghiệp vụ ở CatalogService. */
final class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(Request $request): View
    {
        $school = $request->user()->school;
        Gate::authorize('manageCatalog', $school);

        return view('admin.catalog.index', [
            'subjects' => Subject::query()->where('school_id', $school->id)->with('levels')->orderBy('name')->get(),
            'periods' => Period::query()->where('school_id', $school->id)->orderBy('number')->get(),
            'rooms' => Room::query()->where('school_id', $school->id)->orderBy('name')->get(),
        ]);
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $this->subjectData($request, true);
        $subject = $this->catalog->saveSubject($request->user(), null, $data);

        return $this->done("Đã thêm môn {$subject->name}.", 'mon');
    }

    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $this->catalog->saveSubject($request->user(), $subject, $this->subjectData($request, false));

        return $this->done('Đã lưu môn '.$subject->name.'.', 'mon');
    }

    public function destroySubject(Request $request, Subject $subject): RedirectResponse
    {
        $this->catalog->deleteSubject($request->user(), $subject);

        return $this->done("Đã xóa môn {$subject->name}.", 'mon');
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $period = $this->catalog->savePeriod($request->user(), null, $this->periodData($request));

        return $this->done("Đã thêm tiết {$period->number}.", 'tiet');
    }

    public function updatePeriod(Request $request, Period $period): RedirectResponse
    {
        $this->catalog->savePeriod($request->user(), $period, $this->periodData($request));

        return $this->done("Đã lưu tiết {$period->number}.", 'tiet');
    }

    public function destroyPeriod(Request $request, Period $period): RedirectResponse
    {
        $this->catalog->deletePeriod($request->user(), $period);

        return $this->done("Đã xóa tiết {$period->number}.", 'tiet');
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $room = $this->catalog->saveRoom($request->user(), null, $this->roomData($request));

        return $this->done("Đã thêm phòng {$room->name}.", 'phong');
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $this->catalog->saveRoom($request->user(), $room, $this->roomData($request));

        return $this->done("Đã lưu phòng {$room->name}.", 'phong');
    }

    public function destroyRoom(Request $request, Room $room): RedirectResponse
    {
        $this->catalog->deleteRoom($request->user(), $room);

        return $this->done("Đã xóa phòng {$room->name}.", 'phong');
    }

    public function preset(Request $request): RedirectResponse
    {
        $added = $this->catalog->applyPreset($request->user());
        $total = array_sum($added);

        return $this->done(
            $total === 0
                ? 'Trường đã có đủ bộ mẫu, không thêm gì.'
                : "Đã thêm {$added['subjects']} môn, {$added['periods']} tiết, {$added['combinations']} tổ hợp.",
            null,
        );
    }

    /** @return array<string, mixed> */
    private function subjectData(Request $request, bool $creating): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_column(SubjectType::cases(), 'value'))],
            'is_elective' => ['nullable', 'boolean'],
            'levels' => ['nullable', 'array'],
            'levels.10' => ['nullable', 'integer', 'between:1,300'],
            'levels.11' => ['nullable', 'integer', 'between:1,300'],
            'levels.12' => ['nullable', 'integer', 'between:1,300'],
        ];

        if ($creating) {
            $rules['code'] = ['required', 'string', 'regex:/^[A-Za-z0-9_]{1,20}$/'];
        }

        $data = $request->validate($rules, [
            'code.regex' => 'Mã môn chỉ gồm chữ không dấu, số, gạch dưới, tối đa 20 ký tự.',
            'levels.*.between' => 'Số tiết cả năm phải từ 1 đến 300.',
            'levels.*.integer' => 'Số tiết cả năm phải là số nguyên.',
        ]);

        $data['is_elective'] = (bool) ($data['is_elective'] ?? false);
        $data['name'] = trim((string) preg_replace('/\s+/u', ' ', $data['name']));
        $data['levels'] = collect([10, 11, 12])->mapWithKeys(fn (int $g): array => [
            $g => ($data['levels'][$g] ?? '') === '' ? null : (int) $data['levels'][$g],
        ])->all();

        return $data;
    }

    /** @return array{number: int, start_time: string, end_time: string} */
    private function periodData(Request $request): array
    {
        return $request->validate([
            'number' => ['required', 'integer', 'between:1,15'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ], [
            'end_time.after' => 'Giờ kết thúc phải sau giờ bắt đầu.',
            'number.between' => 'Số tiết từ 1 đến 15.',
        ]);
    }

    /** @return array{name: string, capacity: ?int} */
    private function roomData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'between:1,500'],
        ]);

        return ['name' => trim($data['name']), 'capacity' => $data['capacity'] ?? null];
    }

    private function done(string $message, ?string $anchor): RedirectResponse
    {
        return redirect(route('admin.catalog.index').($anchor ? '#'.$anchor : ''))->with('status', $message);
    }
}
