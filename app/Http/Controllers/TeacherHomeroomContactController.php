<?php

namespace App\Http\Controllers;

use App\Models\SchoolClass;
use App\Services\Homeroom\ParentContactService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Danh sách liên lạc phụ huynh của lớp chủ nhiệm và tải CSV. Vai trò do route (EnsureRole), quyền trên từng lớp do
 * can:manageHomeroom,schoolClass. Chỉ đọc.
 */
final class TeacherHomeroomContactController extends Controller
{
    public function __construct(private readonly ParentContactService $contacts) {}

    public function show(Request $request, SchoolClass $schoolClass): View
    {
        $data = $this->contacts->forClass($schoolClass);

        return view('teacher.homeroom.contacts', [
            'class' => $schoolClass,
            'rows' => $data['rows'],
            'summary' => $data['summary'],
        ]);
    }

    public function csv(Request $request, SchoolClass $schoolClass): StreamedResponse
    {
        $lines = $this->contacts->csvRows($this->contacts->forClass($schoolClass)['rows']);
        $name = 'lien-lac-phu-huynh-'.(Str::slug((string) $schoolClass->name) ?: 'lop').'.csv';

        return response()->streamDownload(function () use ($lines): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($lines as $line) {
                fputcsv($out, $line, ',', '"', '');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
