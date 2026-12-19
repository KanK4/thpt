<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nhận xét môn học của giáo viên bộ môn cho một học sinh trong một học kỳ
 * (duy nhất theo student_id + subject_id + semester_id). Chỉ giáo viên dạy môn đó cho lớp đó viết và sửa.
 */
class SubjectComment extends Model
{
    protected $fillable = [
        'school_id',
        'student_id',
        'subject_id',
        'semester_id',
        'content',
        'written_by',
    ];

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

    public function writer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'written_by');
    }
}
