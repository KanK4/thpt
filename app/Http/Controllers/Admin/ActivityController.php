<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Nhật ký hoạt động của trường (chỉ xem): lọc theo hành động, người làm, khoảng ngày. */
final class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $school = $request->user()->school;
        Gate::authorize('viewActivity', $school);

        $filters = $request->validate([
            'action' => ['nullable', Rule::enum(ActivityAction::class)],
            'user' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $logs = ActivityLog::query()->where('school_id', $school->id)
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($filters['user'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->with('user:id,full_name,username')
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(30)->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'details' => new ActivityDetails($school->id, $logs->getCollection()),
            'filters' => $filters,
            'actions' => ActivityAction::cases(),
            'users' => User::query()->where('school_id', $school->id)
                ->whereIn('id', ActivityLog::query()->select('user_id')->where('school_id', $school->id))
                ->orderBy('full_name')->get(['id', 'full_name', 'username']),
        ]);
    }
}
