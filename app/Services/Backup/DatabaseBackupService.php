<?php

namespace App\Services\Backup;

use Closure;
use RuntimeException;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Sao lưu CSDL bằng mysqldump và dọn các bản sao lưu cũ. Không đụng dữ liệu ứng dụng.
 * Mật khẩu CSDL chỉ đi qua biến môi trường MYSQL_PWD của tiến trình con, không nằm trong danh sách tham số
 * (để không lộ trong danh sách tiến trình) và không bao giờ xuất hiện trong thông điệp lỗi.
 *
 * Ba tham số của constructor đều tùy chọn: để null thì đọc config('backup') và kết nối CSDL mặc định;
 * test truyền mảng cấu hình và một hàm chạy giả để không gọi mysqldump thật.
 */
final class DatabaseBackupService
{
    private const PREFIX = 'db-';

    private const SUFFIX = '.sql';

    /**
     * @param array<string, mixed>|null $config nội dung config('backup')
     * @param array<string, mixed>|null $database cấu hình kết nối CSDL (driver, host, port, database, username, password)
     * @param (Closure(list<string>, array<string, string>): array{0: int, 1: string})|null $runner nhận (lệnh, biến môi trường), trả [mã thoát, nội dung stderr]
     */
    public function __construct(
        private readonly ?array $config = null,
        private readonly ?array $database = null,
        private readonly ?Closure $runner = null,
    ) {}

    /**
     * Tạo một bản sao lưu mới và trả về đường dẫn tuyệt đối của tệp.
     *
     * @throws RuntimeException nếu không phải CSDL MySQL hay MariaDB, thiếu tên CSDL, hoặc mysqldump lỗi
     */
    public function run(): string
    {
        $db = $this->db();

        if (! in_array($db['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Chi sao luu duoc CSDL MySQL hoac MariaDB.');
        }

        $name = trim((string) ($db['database'] ?? ''));

        if ($name === '') {
            throw new RuntimeException('Chua cau hinh ten CSDL.');
        }

        $disk = Storage::disk('local');
        $directory = (string) $this->setting('directory');
        $disk->makeDirectory($directory);

        $relative = $directory.'/'.self::PREFIX.$name.'-'.now()->format('Ymd-His').self::SUFFIX;
        $path = $disk->path($relative);

        [$command, $env] = $this->command($path);
        [$code, $error] = $this->execute($command, $env);

        if ($code !== 0 || ! is_file($path) || filesize($path) === 0) {
            $disk->delete($relative);

            $detail = trim($error) === '' ? '' : ': '.mb_substr(trim($error), 0, 300);

            throw new RuntimeException("mysqldump that bai (ma {$code}){$detail}");
        }

        return $path;
    }

    /**
     * Xóa các bản sao lưu cũ hơn keep_days ngày (chỉ tệp db-*.sql trong thư mục sao lưu).
     *
     * @return int số tệp đã xóa
     */
    public function prune(): int
    {
        $disk = Storage::disk('local');
        $limit = now()->subDays((int) $this->setting('keep_days'))->getTimestamp();
        $deleted = 0;

        foreach ($disk->files((string) $this->setting('directory')) as $file) {
            $base = basename($file);

            if (str_starts_with($base, self::PREFIX) && str_ends_with($base, self::SUFFIX) && $disk->lastModified($file) < $limit) {
                $disk->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Dựng lệnh mysqldump và biến môi trường (mật khẩu chỉ nằm ở biến môi trường).
     *
     * @return array{0: list<string>, 1: array<string, string>}
     */
    public function command(string $file): array
    {
        $db = $this->db();

        $command = [(string) $this->setting('mysqldump_path')];

        if (($db['host'] ?? '') !== '') {
            $command[] = '--host='.$db['host'];
        }

        if (($db['port'] ?? '') !== '') {
            $command[] = '--port='.$db['port'];
        }

        $command[] = '--user='.(string) ($db['username'] ?? '');
        $command[] = '--single-transaction';
        $command[] = '--quick';
        $command[] = '--routines';
        $command[] = '--default-character-set=utf8mb4';
        $command[] = '--result-file='.$file;
        $command[] = (string) ($db['database'] ?? '');

        $password = (string) ($db['password'] ?? '');

        return [$command, $password === '' ? [] : ['MYSQL_PWD' => $password]];
    }

    /**
     * @param list<string> $command
     * @param array<string, string> $env
     * @return array{0: int, 1: string}
     */
    private function execute(array $command, array $env): array
    {
        if ($this->runner !== null) {
            return ($this->runner)($command, $env);
        }

        try {
            $process = new Process($command, null, $env);
            $process->setTimeout((float) $this->setting('timeout'));
            $process->run();
        } catch (Throwable $e) {
            throw new RuntimeException('Khong chay duoc mysqldump (kiem tra BACKUP_MYSQLDUMP_PATH): '.$e::class);
        }

        return [$process->getExitCode() ?? 1, $process->getErrorOutput()];
    }

    private function setting(string $key): mixed
    {
        return ($this->config ?? config('backup'))[$key];
    }

    /** @return array<string, mixed> */
    private function db(): array
    {
        return $this->database ?? config('database.connections.'.config('database.default'));
    }
}