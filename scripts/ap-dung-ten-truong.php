<?php
// Chạy 1 lần (chạy lại cũng không sao): php scripts/ap-dung-ten-truong.php
chdir(dirname(__DIR__));

function sua(string $file, callable $fn): void
{
    if (! is_file($file)) { echo "THIEU    $file\n"; return; }
    $old = file_get_contents($file);
    $new = $fn($old);
    if ($new === $old) { echo "bo qua   $file\n"; return; }
    file_put_contents($file, $new);
    echo "da sua   $file\n";
}

$ten = "{{ \$tenTruong ?? 'THPT ABC' }}";
foreach (['layouts/admin', 'layouts/teacher', 'layouts/student', 'layouts/guest', 'auth/login', 'home', 'errors/403'] as $v) {
    sua("resources/views/$v.blade.php", fn ($s) => str_contains($s, '$tenTruong') ? $s : str_replace('THPT ABC', $ten, $s));
}

sua('resources/views/layouts/admin.blade.php', fn ($s) => str_contains($s, '$logoTruong') ? $s : preg_replace_callback(
    '~(<span class="adm-brand-mark"[^>]*>)(.*?)(</span>)~s',
    fn ($m) => $m[1].'@if (! empty($logoTruong))<img src="{{ $logoTruong }}" alt="" style="width:100%;height:100%;object-fit:contain;border-radius:inherit;background:#fff">@else'.$m[2].'@endif'.$m[3],
    $s
));

sua('public/css/admin.css', fn ($s) => str_contains($s, 'ten-truong') ? $s
    : $s."\n/* ten-truong: tên dài không làm vỡ menu */\n.adm-brand-text{min-width:0}\n.adm-brand-title,.adm-top-brand{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}\n.adm-top-brand{min-width:0}\n");

// Trả trang Cá nhân về như cũ (gỡ phần đã chèn ở bản trước).
sua('resources/views/profile/show.blade.php', fn ($s) => preg_replace('~^@includeWhen\([^\n]*\'profile\.school\'\)\r?\n~m', '', $s));
if (is_file('resources/views/profile/school.blade.php') && unlink('resources/views/profile/school.blade.php')) {
    echo "da xoa   resources/views/profile/school.blade.php\n";
}

// Mục "Thông tin trường" trong menu quản trị.
sua('resources/views/admin/partials/nav.blade.php', fn ($s) => str_contains($s, 'admin.school.edit') ? $s : preg_replace(
    '~(\'Hệ thống\'\s*=>\s*\[)~u',
    "$1\n            ['admin.school.edit', 'admin.school.*', 'Thông tin trường', 'cap'],",
    $s
));

// Ảnh trường lấp đầy ô ở góc menu.
sua('resources/views/layouts/admin.blade.php', fn ($s) => str_replace('object-fit:contain;border-radius:inherit', 'object-fit:cover;border-radius:inherit', $s));

sua('routes/web.php', fn ($s) => str_contains($s, 'school.php') ? $s : rtrim($s)."\n\nrequire __DIR__.'/school.php';\n");
