<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    // failed_login_attempts và locked_until KHÔNG cho gán hàng loạt: chỉ dịch vụ đăng nhập được đặt.
    protected $fillable = [
        'school_id',
        'username',
        'password',
        'role',
        'full_name',
        'must_change_password',
        'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** Hồ sơ học sinh của tài khoản học sinh (students.user_id). */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'user_id');
    }

    /** Hồ sơ giáo viên của tài khoản giáo viên (teachers.user_id). */
    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class, 'user_id');
    }

    /** Học sinh là con của tài khoản phụ huynh (students.parent_user_id). */
    public function child(): HasOne
    {
        // Phụ huynh có nhiều con: ưu tiên con đang xem gần nhất.
        return $this->hasOne(Student::class, 'parent_user_id')
            ->orderByRaw('students.id = ? desc', [(int) session('child_id', 0)])
            // Chưa chọn thì ưu tiên con đang học, rồi đã tốt nghiệp, sau cùng là con đã nghỉ.
            ->orderByRaw("case students.status when 'active' then 0 when 'graduated' then 1 else 2 end")
            ->orderBy('students.student_code');
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** Địa chỉ ảnh đại diện của chính người dùng (kèm mã phiên bản để đổi ảnh là thấy ngay), null nếu chưa có. */
    public function avatarUrl(): ?string
    {
        if ($this->avatar_path === null) {
            return null;
        }

        return route('profile.avatar.show', ['v' => substr(pathinfo($this->avatar_path, PATHINFO_FILENAME), 0, 8)]);
    }

    /** Chữ cái đầu của họ và tên, dùng cho avatar khi chưa có ảnh. */
    public function initials(): string
    {
        $words = preg_split('/\s+/u', trim($this->full_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return '';
        }

        return mb_strtoupper(mb_substr($words[0], 0, 1).(count($words) > 1 ? mb_substr($words[array_key_last($words)], 0, 1) : ''));
    }
}