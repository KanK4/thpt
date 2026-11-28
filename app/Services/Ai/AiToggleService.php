<?php

namespace App\Services\Ai;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * NƠI DUY NHẤT bật và tắt Trợ lý AI của một trường (dòng settings riêng của trường, ghi đè dòng chung).
 * Kiểm quyền bằng SchoolPolicy::manageAi. Chỉ ghi activity_logs khi giá trị hiệu lực thật sự đổi.
 * Khóa dòng trường trước, rồi mới đọc và ghi settings.
 */
final class AiToggleService
{
    private const SUBJECT_TYPE = 'school';

    public function __construct(
        private readonly ?AiSettings $settings = null,
    ) {}

    /** Ném AuthorizationException nếu không có quyền. */
    public function setEnabled(User $actor, School $school, bool $enabled): void
    {
        DB::transaction(function () use ($actor, $school, $enabled): void {
            $school = School::query()->lockForUpdate()->findOrFail($school->id);

            Gate::forUser($actor)->authorize('manageAi', $school);

            $was = ($this->settings ?? new AiSettings())->isEnabled($school->id);

            Setting::query()->updateOrCreate(
                ['school_id' => $school->id, 'setting_key' => config('ai.enabled_key')],
                ['setting_value' => $enabled ? '1' : '0'],
            );

            if ($was === $enabled) {
                return;
            }

            ActivityLog::query()->create([
                'school_id' => $school->id,
                'user_id' => $actor->id,
                'action' => ($enabled ? ActivityAction::AiEnabled : ActivityAction::AiDisabled)->value,
                'subject_type' => self::SUBJECT_TYPE,
                'subject_id' => $school->id,
                'details' => ['enabled' => $enabled],
            ]);
        });
    }
}