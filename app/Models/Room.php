<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'name',
        'capacity',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    /** Tên để hiển thị, không lặp chữ "Phòng" với phòng đã tên sẵn như "Phòng thí nghiệm Lý". */
    public static function label(string $name): string
    {
        return mb_stripos($name, 'phòng') === 0 ? $name : 'Phòng '.$name;
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
