<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use HasFactory;

    // grades_locked_at không cho gán hàng loạt: chỉ thao tác khóa/mở khóa điểm của admin được đặt.
    protected $fillable = [
        'school_id',
        'academic_year_id',
        'number',
        'start_date',
        'end_date',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'grades_locked_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class, 'semester_id');
    }

    public function isLocked(): bool
    {
        return $this->grades_locked_at !== null;
    }
}
