<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nhận xét học bạ chung của GVCN cho một học sinh trong một học kỳ (duy nhất theo student_id + semester_id).
 * Chỉ GVCN xem và sửa; học sinh, phụ huynh chưa xem được.
 */
class HomeroomComment extends Model
{
    protected $fillable = [
        'school_id',
        'student_id',
        'semester_id',
        'content',
        'written_by',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function writer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'written_by');
    }
}
