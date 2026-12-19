# Gộp code cần cho phần chung giáo viên -> docs\GV_CHUNG_CODE.txt (chạy ở thư mục gốc dự án)
$paths = @(
  'app\Http\Controllers\TeacherScoreController.php',
  'app\Http\Controllers\TeacherHomeroomAnnouncementController.php',
  'app\Http\Controllers\TeacherHomeroomExportController.php',
  'app\Services\Homeroom\HomeroomAnnouncementService.php',
  'app\Services\Homeroom\ClassReportService.php',
  'app\Services\Announcements\AnnouncementService.php',
  'app\Policies\ScorePolicy.php',
  'config\grading.php',
  'resources\views\teacher\scores\index.blade.php'
)
foreach ($dir in 'app\Policies', 'app\Models') {
  foreach ($f in (Get-ChildItem $dir -Filter '*Assignment*.php' -File -ErrorAction SilentlyContinue)) {
    $paths += (Resolve-Path -Relative $f.FullName).TrimStart('.\')
  }
}
foreach ($f in (Get-ChildItem resources\views\teacher\homeroom -Filter 'announce*' -File -ErrorAction SilentlyContinue)) {
  $paths += (Resolve-Path -Relative $f.FullName).TrimStart('.\')
}
foreach ($f in (Get-ChildItem database\migrations -Filter '*assignment*' -File -ErrorAction SilentlyContinue)) {
  $paths += (Resolve-Path -Relative $f.FullName).TrimStart('.\')
}
$paths = $paths | Select-Object -Unique

$out = @()
foreach ($p in $paths) {
  if (Test-Path $p) { $out += "=== FILE: $p"; $out += (Get-Content $p -Raw -Encoding UTF8); $out += '' }
  else { $out += "=== MISSING: $p"; $out += '' }
}
$show = 'resources\views\teacher\scores\show.blade.php'
if (Test-Path $show) { $out += "=== FILE (80 dong dau): $show"; $out += (Get-Content $show -Encoding UTF8 -TotalCount 80); $out += '' }
$out += '=== DANH SACH MIGRATION'
$out += (Get-ChildItem database\migrations -File | Select-Object -ExpandProperty Name)
$out | Set-Content docs\GV_CHUNG_CODE.txt -Encoding UTF8
Write-Host ("Xong: docs\GV_CHUNG_CODE.txt (" + [math]::Round((Get-Item docs\GV_CHUNG_CODE.txt).Length / 1KB) + " KB). Dong MISSING: " + (($out | Where-Object { $_ -like '=== MISSING*' }).Count))
