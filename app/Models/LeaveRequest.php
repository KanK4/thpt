<?php

namespace App\Models;

use App\Enums\LeaveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Đơn xin nghỉ do phụ huynh gửi. Ghi qua LeaveRequestService. */
class LeaveRequest extends Model
{
    protected $fillable = [
        'school_id',
        'class_id',
        'student_id',
        'from_date',
        'to_date',
        'reason',
        'status',
        'requested_by',
        'decided_by',
        'decided_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'from_date' => 'date',
            'to_date' => 'date',
            'status' => LeaveStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /** "05/10/2026" hoặc "05/10/2026 – 07/10/2026". */
    public function period(): string
    {
        $from = $this->from_date->format('d/m/Y');

        return $this->from_date->equalTo($this->to_date) ? $from : $from.' – '.$this->to_date->format('d/m/Y');
    }

    /** Id học sinh của lớp có đơn đã duyệt bao gồm ngày này. */
    public static function approvedStudentIds(int $classId, \Carbon\CarbonInterface $date): array
    {
        return self::query()
            ->where('class_id', $classId)
            ->where('status', \App\Enums\LeaveStatus::Approved->value)
            ->whereDate('from_date', '<=', $date->toDateString())
            ->whereDate('to_date', '>=', $date->toDateString())
            ->pluck('student_id')->all();
    }
}
