<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Student extends Model
{
    use HasFactory;

    // Học sinh chỉ được tự sửa SĐT và ảnh: giới hạn này đặt ở FormRequest/Policy, không ở Model.
    protected $fillable = [
        'school_id',
        'user_id',
        'parent_user_id',
        'student_code',
        'full_name',
        'date_of_birth',
        'gender',
        'phone',
        'avatar_path',
        'status',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }
}
