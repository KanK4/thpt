<?php

namespace App\Models;

use App\Enums\SubjectType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'code',
        'name',
        'type',
        'is_elective',
    ];

    protected function casts(): array
    {
        return [
            'type' => SubjectType::class,
            'is_elective' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(SubjectLevel::class, 'subject_id');
    }

    public function combinations(): BelongsToMany
    {
        return $this->belongsToMany(Combination::class, 'combination_subjects', 'subject_id', 'combination_id');
    }
}
