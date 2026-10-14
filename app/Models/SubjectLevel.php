<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_id',
        'grade_level',
        'periods_per_year',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'periods_per_year' => 'integer',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
