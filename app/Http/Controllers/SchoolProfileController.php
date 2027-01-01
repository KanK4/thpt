<?php

namespace App\Http\Controllers;

use App\Support\SchoolBrand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Tên trường và ảnh trường. Chỉ sửa được trường của chính quản trị đang đăng nhập (không có id trên URL). */
final class SchoolProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.school.edit', ['school' => $request->user()->school]);
    }

    public function update(Request $request): RedirectResponse
    {
        $school = $request->user()->school;

        $data = $request->validateWithBag('school', [
            'school_name' => ['required', 'string', 'max:150'],
            'school_code' => ['sometimes', 'required', 'string', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('schools', 'code')->ignore($school->id)],
        ], [
            'school_name.required' => 'Hãy nhập tên trường.',
            'school_name.max' => 'Tên trường tối đa 150 ký tự.',
            'school_code.required' => 'Hãy nhập mã trường.',
            'school_code.max' => 'Mã trường tối đa 30 ký tự.',
            'school_code.regex' => 'Mã trường chỉ gồm chữ không dấu, số và . _ -',
            'school_code.unique' => 'Mã trường này đã được dùng.',
        ]);

        $school->update(['name' => $data['school_name'], 'code' => $data['school_code'] ?? $school->code]);

        return redirect()->route('admin.school.edit')->with('status', 'Đã lưu thông tin trường.');
    }

    public function storeLogo(Request $request): RedirectResponse
    {
        $request->validateWithBag('school', [
            'school_logo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ], [
            'school_logo.required' => 'Hãy chọn một ảnh.',
            'school_logo.mimes' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
            'school_logo.max' => 'Ảnh tối đa 2 MB.',
            'school_logo.dimensions' => 'Ảnh tối đa 4000 × 4000 điểm ảnh.',
        ]);

        $source = @imagecreatefromstring($request->file('school_logo')->get());

        if ($source === false) {
            return back()->withErrors(['school_logo' => 'Không đọc được ảnh này.'], 'school');
        }

        // Giữ trọn logo (không cắt), thu về tối đa 256px, giữ nền trong suốt.
        $w = imagesx($source);
        $h = imagesy($source);
        $scale = min(1, 256 / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dest = imagecreatetruecolor($nw, $nh);
        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        imagecopyresampled($dest, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagepng($dest);
        $png = ob_get_clean();

        $school = $request->user()->school;
        $old = $school->logo_path;
        $path = 'school-logos/'.Str::uuid().'.png';

        if (! Storage::disk('local')->put($path, $png)) {
            return back()->withErrors(['school_logo' => 'Chưa lưu được ảnh. Hãy thử lại.'], 'school');
        }

        $school->forceFill(['logo_path' => $path])->save();

        if ($old !== null) {
            Storage::disk('local')->delete($old);
        }

        return redirect()->route('admin.school.edit')->with('status', 'Đã cập nhật ảnh trường.');
    }

    public function destroyLogo(Request $request): RedirectResponse
    {
        $school = $request->user()->school;
        $old = $school->logo_path;

        if ($old !== null) {
            $school->forceFill(['logo_path' => null])->save();
            Storage::disk('local')->delete($old);
        }

        return redirect()->route('admin.school.edit')->with('status', 'Đã xóa ảnh trường.');
    }

    public function logo(): Response
    {
        $path = SchoolBrand::school()?->logo_path;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
