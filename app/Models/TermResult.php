<?php

namespace App\Models;

use App\Enums\ScoreStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TermResult extends Model
{
    use HasFactory;

    protected $table = 'term_results';

    protected $fillable = [
        'school_id',
        'student_id',
        'semester_id',
        'academic_rating',
        'conduct_rating',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScoreStatus::class,
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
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
