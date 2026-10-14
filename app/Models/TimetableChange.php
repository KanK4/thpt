<?php

namespace App\Models;

use App\Enums\TimetableChangeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableChange extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'timetable_entry_id',
        'change_date',
        'type',
        'new_teacher_id',
        'new_room_id',
        'note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'change_date' => 'date',
            'type' => TimetableChangeType::class,
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'timetable_entry_id');
    }

    public function newTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'new_teacher_id');
    }

    public function newRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'new_room_id');
    }
}
