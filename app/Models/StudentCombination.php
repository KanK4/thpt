<?php

namespace App\Models;

use App\Enums\ScoreSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentCombination extends Model
{
    use HasFactory;

    protected $table = 'student_combinations';

    protected $fillable = [
        'student_id',
        'combination_id',
        'score_source',
        'academic_year_id',
    ];

    protected function casts(): array
    {
        return [
            'score_source' => ScoreSource::class,
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function combination(): BelongsTo
    {
        return $this->belongsTo(Combination::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
