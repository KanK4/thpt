<?php

namespace App\Models;

use App\Enums\CommentOutcome;
use App\Enums\ScoreStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentResult extends Model
{
    use HasFactory;

    protected $table = 'comment_results';

    protected $fillable = [
        'school_id',
        'student_id',
        'subject_id',
        'semester_id',
        'result',
        'status',
        'entered_by',
    ];

    protected function casts(): array
    {
        return [
            'result' => CommentOutcome::class,
            'status' => ScoreStatus::class,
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

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ScoreStatus::Published->value);
    }
}
