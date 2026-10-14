<?php

namespace App\Models;

use App\Enums\ScoreStatus;
use App\Enums\ScoreType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Score extends Model
{
    use HasFactory;

    // Mọi đường đọc của học sinh, phụ huynh, phân tích, biểu đồ, thông báo, AI phải dùng ->published().
    protected $fillable = [
        'school_id',
        'student_id',
        'subject_id',
        'semester_id',
        'type',
        'seq',
        'value',
        'score_date',
        'status',
        'published_at',
        'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => ScoreType::class,
            'status' => ScoreStatus::class,
            'seq' => 'integer',
            'value' => 'decimal:2',
            'score_date' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ScoreAuditLog::class, 'score_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ScoreStatus::Published->value);
    }
}
