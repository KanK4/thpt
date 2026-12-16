# Gop code can thiet cho phan GVCN thanh docs\GVCN_CODE.txt
# Chay tu thu muc goc du an:
#   powershell -ExecutionPolicy Bypass -File docs\tao-code-gvcn.ps1
# File nao khong ton tai chi canh bao, khong dung. KHONG them .env.

$ErrorActionPreference = 'Continue'
$out = 'docs\GVCN_CODE.txt'

# File cu the (duong dan tuong doi tu thu muc goc)
$files = @(
  'routes/web.php',
  'config/grading.php',
  'tests/TestCase.php',

  # Layout, giao dien giao vien
  'resources/views/layouts/teacher.blade.php',
  'public/css/teacher.css',
  'resources/views/notifications/index.blade.php',
  'app/Http/Controllers/NotificationController.php',
  'app/Http/Controllers/NotificationReadController.php',

  # Quyen
  'app/Policies/StudentPolicy.php',
  'app/Policies/ScorePolicy.php',
  'app/Policies/TeachingAssignmentPolicy.php',
  'app/Policies/SemesterPolicy.php',
  'app/Http/Middleware/EnsureRole.php',
  'app/Providers/AppServiceProvider.php',

  # Model lien quan
  'app/Models/User.php',
  'app/Models/Teacher.php',
  'app/Models/Student.php',
  'app/Models/SchoolClass.php',
  'app/Models/ClassStudent.php',
  'app/Models/TeachingAssignment.php',
  'app/Models/AcademicYear.php',
  'app/Models/Semester.php',
  'app/Models/Subject.php',
  'app/Models/SubjectLevel.php',
  'app/Models/Score.php',
  'app/Models/CommentResult.php',
  'app/Models/TermResult.php',
  'app/Models/Announcement.php',
  'app/Models/AnnouncementRecipient.php',
  'app/Models/TimetableEntry.php',
  'app/Models/TimetableChange.php',
  'app/Models/Period.php',
  'app/Models/ActivityLog.php',

  # Enum
  'app/Enums/Role.php',
  'app/Enums/ScoreType.php',
  'app/Enums/CommentOutcome.php',
  'app/Enums/AnnouncementType.php',
  'app/Enums/ActivityAction.php',
  'app/Enums/InsightKind.php',

  # Dich vu tinh diem, canh bao, thong bao, TKB
  'app/Services/Grading/GradeCalculator.php',
  'app/Services/Dashboard/StudentReportService.php',
  'app/Services/Dashboard/SemesterReport.php',
  'app/Services/Dashboard/SubjectAverage.php',
  'app/Services/Dashboard/DashboardService.php',
  'app/Services/Dashboard/StudentScoreTableService.php',
  'app/Services/Analysis/Insight.php',
  'app/Services/Analysis/InsightDetector.php',
  'app/Services/Scores/SemesterResolver.php',
  'app/Services/Scores/SemesterLockService.php',
  'app/Services/Scores/ScoreSheetService.php',
  'app/Services/Scores/ScoreSheet.php',
  'app/Services/Announcements/AnnouncementItem.php',
  'app/Services/Announcements/AnnouncementService.php',
  'app/Services/Timetable/TimetableService.php',
  'app/Services/Timetable/TimetableLesson.php',

  # AI (dung lai cho nhom G)
  'config/ai.php',
  'app/Services/Ai/AiSettings.php',
  'app/Services/Ai/AiClient.php',
  'app/Services/Ai/AiChatService.php',

  # Seeder va factory (xem GV nao la chu nhiem)
  'database/seeders/DatabaseSeeder.php',
  'database/seeders/AcademicSeeder.php',
  'database/seeders/PeopleSeeder.php',
  'database/seeders/ScoreSeeder.php',
  'database/seeders/TimetableSeeder.php',
  'database/factories/UserFactory.php',

  # Test mau
  'tests/Feature/Scores/TeacherScoreControllerTest.php',
  'tests/Feature/Dashboard/StudentDashboardTest.php',
  'tests/Feature/Notifications/NotificationPageTest.php',

  # File moi
  'tests/Feature/Homeroom/HomeroomAccessTest.php',
  'tests/Feature/Homeroom/StudentReportBatchTest.php',
  'app/Policies/SchoolClassPolicy.php',
  'app/Services/Homeroom/HomeroomClassService.php',
  'app/Enums/AcademicRating.php',
  'app/Services/Homeroom/AcademicClassifier.php',
  'app/Services/Homeroom/ClassReportService.php',
  'tests/Feature/Homeroom/AcademicClassifierTest.php',
  'tests/Feature/Homeroom/ClassReportServiceTest.php',
  'app/Services/Homeroom/ClassAlertService.php',
  'app/Http/Controllers/TeacherHomeroomController.php',
  'tests/Feature/Homeroom/HomeroomDashboardTest.php'
)

# Thu muc gop ca thu muc (bo qua neu khong co)
$dirs = @(
  'resources/views/teacher',
  'app/Services/Homework',
  'database/migrations'
)

# Cac controller giao vien nam thang trong Controllers (ten bat dau bang Teacher)
$patterns = @(
  'app/Http/Controllers/Teacher*.php',
  'app/Http/Requests/Scores/*.php',
  'app/Http/Requests/Teacher/*.php',
  'tests/Feature/Homework/*.php',
  'tests/Feature/Teacher*/*.php'
)

$list = New-Object System.Collections.Generic.List[string]
foreach ($f in $files) {
  if (Test-Path $f) { $list.Add($f) } else { Write-Warning "Thieu file: $f" }
}
foreach ($d in $dirs) {
  if (Test-Path $d) {
    Get-ChildItem $d -Recurse -File | ForEach-Object {
      $list.Add((Resolve-Path -Relative $_.FullName).TrimStart('.\').Replace('\','/'))
    }
  } else { Write-Warning "Thieu thu muc: $d" }
}
foreach ($p in $patterns) {
  Get-ChildItem $p -File -ErrorAction SilentlyContinue | ForEach-Object {
    $list.Add((Resolve-Path -Relative $_.FullName).TrimStart('.\').Replace('\','/'))
  }
}

$seen = @{}
$sb = New-Object System.Text.StringBuilder
[void]$sb.AppendLine('# CODE THAM KHAO CHO PHAN GVCN (ban chup, so voi git log truoc khi tin)')
[void]$sb.AppendLine('# Tao luc: ' + (Get-Date -Format 'dd/MM/yyyy HH:mm'))
try { [void]$sb.AppendLine('# Commit: ' + (git log -1 --format=%h)) } catch {}
[void]$sb.AppendLine('')

$count = 0
foreach ($rel in $list) {
  $key = $rel.ToLower()
  if ($seen.ContainsKey($key)) { continue }
  $seen[$key] = $true
  if ($rel -match '(^|/)\.env') { continue }
  [void]$sb.AppendLine('=== FILE: ' + $rel)
  [void]$sb.AppendLine((Get-Content $rel -Raw -Encoding UTF8))
  [void]$sb.AppendLine('')
  $count++
}

Set-Content -Path $out -Value $sb.ToString() -Encoding UTF8
$kb = [math]::Round((Get-Item $out).Length / 1KB)
Write-Host "Da gop $count file vao $out ($kb KB)"