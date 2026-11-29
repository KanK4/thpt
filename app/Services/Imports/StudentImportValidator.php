<?php

namespace App\Services\Imports;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Đối chiếu các dòng đã đọc (StudentImportParser) với CSDL của trường: mã trùng trong tệp, mã đã có trong trường,
 * tên đăng nhập HS/PH đã tồn tại, lớp không có trong năm học hiện tại. Chỉ ĐỌC, không ghi, không kiểm quyền
 * (quyền do SchoolPolicy::importStudents ở nhóm 3). So sánh mã, tên đăng nhập và tên lớp không phân biệt hoa thường.
 */
final class StudentImportValidator
{
    private const CHUNK = 500;

    /**
     * @param list<StudentImportRow> $rows
     *
     * @throws ValidationException khóa "file" nếu trường chưa có năm học hiện tại
     */
    public function validate(int $schoolId, array $rows): StudentImportReport
    {
        $year = AcademicYear::query()
            ->where('school_id', $schoolId)
            ->where('is_current', true)
            ->first();

        if ($year === null) {
            throw ValidationException::withMessages(['file' => 'Trường chưa có năm học hiện tại, chưa nhập được danh sách.']);
        }

        $classIdByName = [];
        foreach (SchoolClass::query()->where('school_id', $schoolId)->where('academic_year_id', $year->id)->get(['id', 'name']) as $class) {
            $classIdByName[mb_strtoupper($class->name)] = (int) $class->id;
        }

        $codes = array_values(array_unique(array_filter(
            array_map(fn (StudentImportRow $row): string => $row->studentCode, $rows),
            fn (string $code): bool => $code !== '',
        )));

        $existingCodes = $this->existingCodes($schoolId, $codes);
        $existingUsernames = $this->existingUsernames(array_merge(
            array_map(fn (string $code): string => 'HS'.$code, $codes),
            array_map(fn (string $code): string => 'PH'.$code, $codes),
        ));

        $errors = [];
        $classIds = [];
        $firstLine = [];

        foreach ($rows as $row) {
            $found = $row->errors;
            $key = mb_strtoupper($row->studentCode);

            if ($row->studentCode !== '') {
                if (isset($firstLine[$key])) {
                    $found[] = "Mã học sinh {$row->studentCode} trùng với dòng {$firstLine[$key]} trong tệp.";
                } else {
                    $firstLine[$key] = $row->line;
                }

                if (isset($existingCodes[$key])) {
                    $found[] = "Mã học sinh {$row->studentCode} đã có trong trường.";
                }

                foreach (['HS', 'PH'] as $prefix) {
                    if (isset($existingUsernames[mb_strtoupper($prefix.$row->studentCode)])) {
                        $found[] = "Tên đăng nhập {$prefix}{$row->studentCode} đã tồn tại.";
                    }
                }
            }

            if ($row->className !== '') {
                $classId = $classIdByName[mb_strtoupper($row->className)] ?? null;

                if ($classId === null) {
                    $found[] = "Lớp {$row->className} không có trong năm học hiện tại ({$year->name}).";
                } else {
                    $classIds[$row->line] = $classId;
                }
            }

            if ($found !== []) {
                $errors[$row->line] = $found;
            }
        }

        return new StudentImportReport((int) $year->id, $rows, $errors, $classIds);
    }

    /**
     * @param list<string> $codes
     * @return array<string, true> mã (chữ hoa) đã có trong trường
     */
    private function existingCodes(int $schoolId, array $codes): array
    {
        $found = [];

        foreach (array_chunk($codes, self::CHUNK) as $chunk) {
            $values = Student::query()
                ->where('school_id', $schoolId)
                ->whereIn('student_code', $chunk)
                ->pluck('student_code');

            foreach ($values as $code) {
                $found[mb_strtoupper((string) $code)] = true;
            }
        }

        return $found;
    }

    /**
     * @param list<string> $usernames
     * @return array<string, true> tên đăng nhập (chữ hoa) đã tồn tại (toàn hệ thống, vì username là duy nhất)
     */
    private function existingUsernames(array $usernames): array
    {
        $found = [];

        foreach (array_chunk($usernames, self::CHUNK) as $chunk) {
            foreach (User::query()->whereIn('username', $chunk)->pluck('username') as $username) {
                $found[mb_strtoupper((string) $username)] = true;
            }
        }

        return $found;
    }
}