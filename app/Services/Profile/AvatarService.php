<?php

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Ảnh đại diện: kiểm tra thật là ảnh, cắt vuông, thu nhỏ 256px, lưu JPEG (bỏ EXIF) ở ổ private.
 * Chỉ cột users.avatar_path được đổi, và chỉ qua service này (cột không nằm trong $fillable).
 */
final class AvatarService
{
    public const DIR = 'avatars';

    public const SIZE = 256;

    private const MAX_PIXELS = 20_000_000;

    public function store(User $user, UploadedFile $file): void
    {
        $data = $this->process($file);
        $disk = Storage::disk('local');
        $path = self::DIR.'/'.Str::uuid()->toString().'.jpg';
        $old = $user->avatar_path;

        if (! $disk->put($path, $data)) {
            $this->fail('Chưa lưu được ảnh. Hãy thử lại.');
        }

        $user->forceFill(['avatar_path' => $path])->save();

        if ($old !== null && $old !== $path) {
            $disk->delete($old);
        }
    }

    public function delete(User $user): void
    {
        $old = $user->avatar_path;

        if ($old === null) {
            return;
        }

        $user->forceFill(['avatar_path' => null])->save();
        Storage::disk('local')->delete($old);
    }

    private function process(UploadedFile $file): string
    {
        if (! extension_loaded('gd')) {
            $this->fail('Máy chủ chưa bật thư viện xử lý ảnh (GD).');
        }

        $real = $file->getRealPath();
        $info = $real ? @getimagesize($real) : false;

        if ($info === false) {
            $this->fail('Tệp không phải là ảnh hợp lệ.');
        }

        [$width, $height, $type] = $info;

        if ($width < 1 || $height < 1 || $width * $height > self::MAX_PIXELS) {
            $this->fail('Ảnh quá lớn về kích thước. Hãy chọn ảnh nhỏ hơn.');
        }

        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($real),
            IMAGETYPE_PNG => @imagecreatefrompng($real),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($real) : false,
            default => false,
        };

        if ($source === false) {
            $this->fail('Không đọc được ảnh này. Hãy thử ảnh JPG, PNG hoặc WebP khác.');
        }

        // Xoay đúng chiều theo EXIF (ảnh chụp bằng điện thoại), nếu máy chủ có hỗ trợ.
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($real);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $rotated = imagerotate($source, $angle, 0);

                if ($rotated !== false) {
                    $source = $rotated;
                }
            }
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $side = min($w, $h);
        $x = intdiv($w - $side, 2);
        $y = intdiv($h - $side, 2);

        $dest = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagefill($dest, 0, 0, imagecolorallocate($dest, 255, 255, 255)); // nền trắng cho PNG trong suốt
        imagecopyresampled($dest, $source, 0, 0, $x, $y, self::SIZE, self::SIZE, $side, $side);

        ob_start();
        imagejpeg($dest, null, 85);
        $data = ob_get_clean();

        if (! is_string($data) || $data === '') {
            $this->fail('Chưa xử lý được ảnh. Hãy thử lại.');
        }

        return $data;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['avatar' => $message]);
    }
}