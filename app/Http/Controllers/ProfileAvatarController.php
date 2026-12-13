<?php

namespace App\Http\Controllers;

use App\Services\Profile\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ảnh đại diện của mọi vai trò (chỉ cần đăng nhập). Không nhận id người dùng trên URL:
 * mỗi người chỉ xem, đổi, xóa được ảnh của chính mình.
 */
final class ProfileAvatarController extends Controller
{
    public function show(Request $request): Response
    {
        $path = $request->user()->avatar_path;
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request, AvatarService $avatars): RedirectResponse
    {
        $request->validate(
            ['avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            [
                'avatar.required' => 'Hãy chọn một ảnh.',
                'avatar.file' => 'Tệp tải lên không hợp lệ.',
                'avatar.mimes' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
                'avatar.max' => 'Ảnh tối đa 2 MB.',
                'avatar.uploaded' => 'Tải ảnh lên không thành công (có thể ảnh vượt 2 MB).',
            ],
        );

        $avatars->store($request->user(), $request->file('avatar'));

        return redirect()->route('profile.show')->with('status', 'Đã cập nhật ảnh đại diện.');
    }

    public function destroy(Request $request, AvatarService $avatars): RedirectResponse
    {
        $avatars->delete($request->user());

        return redirect()->route('profile.show')->with('status', 'Đã xóa ảnh đại diện.');
    }
}