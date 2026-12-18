<?php

namespace App\Models;

use App\Enums\ConductLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Đánh giá rèn luyện của một học sinh trong một học kỳ (duy nhất theo student_id + semester_id).
 * published_at có giá trị nghĩa là GVCN đã chốt: học sinh, phụ huynh mới được xem; đang chốt thì không sửa.
 */
class ConductRating extends Model
{
    protected $fillable = [
        'school_id',
        'student_id',
        'semester_id',
        'level',
        'note',
        'rated_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'level' => ConductLevel::class,
            'published_at' => 'datetime',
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

    public function rater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rated_by');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
