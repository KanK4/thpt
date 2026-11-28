<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiSettingsRequest;
use App\Services\Ai\AiSettings;
use App\Services\Ai\AiToggleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang bật và tắt Trợ lý AI của quản trị trường. Controller mỏng: vai trò do route (EnsureRole),
 * quyền theo trường và nhật ký do AiToggleService (SchoolPolicy::manageAi).
 */
final class AiSettingsController extends Controller
{
    public function __construct(
        private readonly AiToggleService $toggle,
    ) {}

    public function index(Request $request, AiSettings $settings): View
    {
        return view('admin.ai.index', [
            'enabled' => $settings->isEnabled($request->user()->school_id),
        ]);
    }

    public function update(UpdateAiSettingsRequest $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled');

        $this->toggle->setEnabled($request->user(), $request->user()->school, $enabled);

        return redirect()
            ->route('admin.ai.index')
            ->with('status', $enabled ? 'Đã bật Trợ lý AI.' : 'Đã tắt Trợ lý AI.');
    }
}