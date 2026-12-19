<?php

namespace App\Services\Homeroom;

use App\Enums\AcademicRating;
use App\Enums\ConductLevel;

/**
 * Bộ lọc CÓ CẤU TRÚC để tra cứu học sinh của lớp chủ nhiệm (nhóm G2). Đây là thứ DUY NHẤT được chạy:
 * dù người dùng gõ câu hỏi tự nhiên và AI dịch ra, AI cũng chỉ điền các ô dưới đây, KHÔNG sinh SQL.
 * fromArray() lọc sạch mọi giá trị ngoài danh sách cho phép (môn phải thuộc lớp, mức phải đúng enum, điểm 0 đến 10).
 * Lớp thuần: không đụng CSDL, không kiểm quyền.
 */
final class ClassLookupCriteria
{
    public const OP_LT = 'lt';

    public const OP_GTE = 'gte';

    /** Giá trị đặc biệt của "rèn luyện": em chưa được đánh giá. */
    public const CONDUCT_NONE = 'none';

    /**
     * @param int|null $tenths ngưỡng điểm tính bằng phần mười (5,0 là 50), chỉ có khi có đủ môn + phép so sánh + ngưỡng
     */
    public function __construct(
        public readonly ?int $subjectId = null,
        public readonly ?string $op = null,
        public readonly ?int $tenths = null,
        public readonly ?AcademicRating $rating = null,
        public readonly ?string $conduct = null,
        public readonly bool $belowAny = false,
        public readonly bool $declined = false,
    ) {}

    /**
     * @param array<string, mixed> $input khóa: subject, op, value, rating, conduct, below_any, declined
     * @param array<int, string> $subjects môn tính điểm của lớp: id => tên
     */
    public static function fromArray(array $input, array $subjects): self
    {
        $subjectId = self::intOrNull($input['subject'] ?? null);
        $op = $input['op'] ?? null;
        $tenths = self::parseTenths($input['value'] ?? null);

        $hasSubject = $subjectId !== null
            && isset($subjects[$subjectId])
            && in_array($op, [self::OP_LT, self::OP_GTE], true)
            && $tenths !== null;

        $rating = is_string($input['rating'] ?? null) ? AcademicRating::tryFrom(trim($input['rating'])) : null;

        $conduct = null;
        if (is_string($input['conduct'] ?? null)) {
            $value = trim($input['conduct']);
            $conduct = ($value === self::CONDUCT_NONE || ConductLevel::tryFrom($value) !== null) ? $value : null;
        }

        return new self(
            $hasSubject ? $subjectId : null,
            $hasSubject ? $op : null,
            $hasSubject ? $tenths : null,
            $rating,
            $conduct,
            self::bool($input['below_any'] ?? null),
            self::bool($input['declined'] ?? null),
        );
    }

    public function isEmpty(): bool
    {
        return $this->subjectId === null
            && $this->rating === null
            && $this->conduct === null
            && ! $this->belowAny
            && ! $this->declined;
    }

    /** @return array<string, int|string> tham số cho URL (chỉ các ô có giá trị) */
    public function toQuery(): array
    {
        return array_filter([
            'subject' => $this->subjectId,
            'op' => $this->op,
            'value' => $this->tenths === null ? null : intdiv($this->tenths, 10).'.'.($this->tenths % 10),
            'rating' => $this->rating?->value,
            'conduct' => $this->conduct,
            'below_any' => $this->belowAny ? 1 : null,
            'declined' => $this->declined ? 1 : null,
        ], fn ($value): bool => $value !== null);
    }

    /** Ngưỡng điểm dạng chữ có dấu phẩy, ví dụ "5,0". */
    public function valueText(): ?string
    {
        return $this->tenths === null ? null : number_format($this->tenths / 10, 1, ',', '');
    }

    /**
     * Các điều kiện đang áp dụng, viết thành câu tiếng Việt để hiện cho giáo viên kiểm lại.
     *
     * @param array<int, string> $subjects id => tên môn
     * @return list<string>
     */
    public function describe(array $subjects): array
    {
        $items = [];

        if ($this->subjectId !== null) {
            $name = $subjects[$this->subjectId] ?? 'môn đã chọn';
            $items[] = $this->op === self::OP_LT
                ? "{$name} dưới {$this->valueText()}"
                : "{$name} từ {$this->valueText()} trở lên";
        }

        if ($this->rating !== null) {
            $items[] = 'Kết quả học tập: '.$this->rating->label();
        }

        if ($this->conduct !== null) {
            $items[] = 'Rèn luyện: '.($this->conduct === self::CONDUCT_NONE
                ? 'chưa đánh giá'
                : (ConductLevel::tryFrom($this->conduct)?->label() ?? $this->conduct));
        }

        if ($this->belowAny) {
            $items[] = 'Có ít nhất một môn dưới mức đạt';
        }

        if ($this->declined) {
            $items[] = 'Có môn giảm điểm so với học kỳ trước';
        }

        return $items;
    }

    private static function intOrNull(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value) && floor($value) === $value) {
            return (int) $value;
        }

        if (is_string($value) && ctype_digit(trim($value)) && trim($value) !== '') {
            return (int) trim($value);
        }

        return null;
    }

    /** Điểm 0 đến 10, tối đa 2 chữ số thập phân, làm tròn về phần mười. */
    private static function parseTenths(mixed $value): ?int
    {
        if (is_string($value)) {
            $text = trim($value);

            if (! preg_match('/^\d{1,2}([.,]\d{1,2})?$/', $text)) {
                return null;
            }

            $number = (float) str_replace(',', '.', $text);
        } elseif (is_int($value) || is_float($value)) {
            $number = (float) $value;
        } else {
            return null;
        }

        if ($number < 0 || $number > 10) {
            return null;
        }

        return (int) round($number * 10);
    }

    private static function bool(mixed $value): bool
    {
        if ($value === true || $value === 1) {
            return true;
        }

        return is_string($value) && in_array(strtolower(trim($value)), ['1', 'true', 'on', 'yes'], true);
    }
}
