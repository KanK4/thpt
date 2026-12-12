<?php

namespace App\Models;

use App\Enums\HomeworkKind;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Homework extends Model
{
    use HasFactory;

    protected $table = 'homeworks';

    /** title = nội dung báo lịch; description = ghi chú. */
    protected $fillable = [
        'school_id',
        'class_id',
        'subject_id',
        'teacher_id',
        'kind',
        'period_id',
        'title',
        'description',
        'due_at',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'kind' => HomeworkKind::class,
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function statuses(): HasMany
    {
        return $this->hasMany(HomeworkStatus::class, 'homework_id');
    }

    /** "Quá hạn" được tính ra từ hạn nộp, không lưu trong CSDL. */
    public function isOverdue(): bool
    {
        return $this->due_at->isPast();
    }
}