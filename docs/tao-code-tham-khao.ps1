# Gop cac file code tham khao thanh MOT file de tai len Project knowledge.
# Ket qua: storage\app\CODE_THAM_KHAO.md (thu muc bi git bo qua nen khong can commit).
# Chay tu thu muc goc du an:
#   powershell -ExecutionPolicy Bypass -File docs\tao-code-tham-khao.ps1
# Ban nhe (bo file test, CSS va migration, dung khi file qua lon):
#   powershell -ExecutionPolicy Bypass -File docs\tao-code-tham-khao.ps1 -GonNhe
# Khi them file code moi vao danh sach tham khao, sua mang $files ben duoi (cung danh sach voi BOI_CANH.md muc 10).
param([switch]$GonNhe)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

$files = @(
    # Nhom 1 + nhom 5: loi PHP cua nhap diem, cong bo diem, khoa hoc ky
    'routes/web.php',
    'app/Http/Controllers/TeacherScoreController.php',
    'app/Http/Controllers/Admin/SemesterController.php',
    'app/Services/Scores/ScoreEntryService.php',
    'app/Services/Scores/ScorePublishService.php',
    'app/Services/Scores/SemesterLockService.php',
    'app/Services/Scores/ScoreSheetService.php',
    'app/Services/Scores/ScoreSheet.php',
    'app/Services/Scores/SemesterResolver.php',
    'app/Policies/ScorePolicy.php',
    'app/Policies/SemesterPolicy.php',
    'app/Policies/TeachingAssignmentPolicy.php',
    'app/Policies/StudentPolicy.php',
    'app/Http/Requests/Scores/SaveScoreRequest.php',
    'app/Http/Requests/Scores/PublishScoresRequest.php',
    'app/Http/Requests/Scores/UnpublishScoreRequest.php',
    'app/Http/Requests/Admin/UnlockSemesterRequest.php',
    'app/Http/Middleware/EnsureRole.php',
    'app/Enums/ScoreAuditAction.php',
    'app/Enums/ActivityAction.php',
    # Nhom 2: Model, Enum, cau hinh
    'app/Models/User.php',
    'app/Models/Teacher.php',
    'app/Models/TeachingAssignment.php',
    'app/Models/SchoolClass.php',
    'app/Models/Semester.php',
    'app/Models/Score.php',
    'app/Models/Subject.php',
    'app/Models/Student.php',
    'app/Models/ClassStudent.php',
    'app/Models/AcademicYear.php',
    'app/Enums/Role.php',
    'app/Enums/ScoreType.php',
    'app/Enums/ScoreStatus.php',
    'app/Enums/SubjectType.php',
    'config/grading.php',
    # Nhom 3: giao dien
    'resources/views/layouts/guest.blade.php',
    'resources/views/layouts/teacher.blade.php',
    'resources/views/layouts/admin.blade.php',
    'resources/views/home.blade.php',
    'resources/views/errors/403.blade.php',
    'resources/views/teacher/scores/index.blade.php',
    'resources/views/teacher/scores/sheet.blade.php',
    'resources/views/teacher/scores/unpublish.blade.php',
    'resources/views/admin/semesters/index.blade.php',
    'public/css/teacher.css',
    # Nhom 4: factory va test mau
    'database/factories/UserFactory.php',
    'tests/Feature/Scores/ScoreSheetServiceTest.php',
    'tests/Feature/Scores/TeacherScoreControllerTest.php',
    'tests/Feature/Scores/ScorePublishServiceTest.php',
    'tests/Feature/Scores/TeacherScorePublishTest.php',
    'tests/Feature/Scores/SemesterLockServiceTest.php',
    'tests/Feature/Scores/AdminSemesterLockTest.php',
    # Nhom 6: The 4 - trang Tong quan dung so lieu that (BOI_CANH.md muc 10, muc 53 den 69)
    'app/Services/Dashboard/SubjectAverage.php',
    'app/Services/Dashboard/SemesterReport.php',
    'app/Services/Dashboard/StudentReportService.php',
    'tests/Feature/Dashboard/StudentReportServiceTest.php',
    'app/Http/Controllers/StudentDashboardController.php',
    'resources/views/layouts/student.blade.php',
    'resources/views/student/dashboard.blade.php',
    'public/js/student-dashboard.js',
    'resources/views/partials/icons.blade.php',
    'app/Services/Grading/GradeCalculator.php',
    'app/Models/TermResult.php',
    'app/Models/CommentResult.php',
    'app/Models/SubjectLevel.php',
    'app/Http/Controllers/HomeController.php',
    'tests/Feature/Authorization/StudentAccessTest.php',
    'tests/Feature/DemoRouteRemovedTest.php',
    'app/Services/Dashboard/DashboardService.php',
    'tests/Feature/Dashboard/DashboardServiceTest.php',
    'tests/Feature/Dashboard/StudentDashboardTest.php',
    'tests/Feature/Dashboard/StudentLayoutTest.php',
    'public/css/student.css',
    'app/Enums/InsightKind.php',
    'app/Services/Analysis/Insight.php',
    'app/Services/Analysis/InsightDetector.php',
    'tests/Feature/Analysis/InsightDetectorTest.php',
    'app/Http/Controllers/StudentAnalysisController.php',
    'resources/views/student/analysis.blade.php',
    'tests/Feature/Dashboard/StudentAnalysisTest.php',
    'app/Services/Goals/GoalProgress.php',
    'app/Services/Goals/GoalProgressService.php',
    'app/Services/Goals/CombinationResult.php',
    'app/Services/Goals/CombinationScoreService.php',
    'tests/Feature/Goals/GoalProgressServiceTest.php',
    'tests/Feature/Goals/CombinationScoreServiceTest.php',
    'app/Models/Goal.php',
    'app/Models/Combination.php',
    'app/Models/StudentCombination.php',
    'app/Enums/ScoreSource.php',
    'app/Services/Goals/GoalService.php',
    'app/Services/Goals/CombinationChoiceService.php',
    'tests/Feature/Goals/GoalServiceTest.php',
    'tests/Feature/Goals/CombinationChoiceServiceTest.php',
    'app/Http/Requests/Goals/SaveGoalRequest.php',
    'app/Http/Controllers/StudentGoalController.php',
    'resources/views/student/goals.blade.php',
    'tests/Feature/Dashboard/StudentGoalTest.php',
    'app/Http/Requests/Goals/SaveCombinationRequest.php',
    'app/Http/Controllers/StudentCombinationController.php',
    'resources/views/student/combinations.blade.php',
    'tests/Feature/Dashboard/StudentCombinationTest.php',
    'database/seeders/GoalSeeder.php',
    'app/Http/Controllers/ProfileController.php',
    'app/Http/Controllers/Auth/PasswordChangeController.php',
    'app/Http/Requests/Auth/ChangePasswordRequest.php',
    'app/Services/Auth/PasswordChangeService.php',
    'resources/views/profile/show.blade.php',
    'tests/Feature/Profile/ProfileTest.php',
    'tests/Feature/Auth/PasswordChangeTest.php',
    'app/Http/Controllers/NotificationController.php',
    'resources/views/notifications/index.blade.php',
    'tests/Feature/Notifications/NotificationPageTest.php',
    'app/Models/TimetableEntry.php',
    'app/Models/TimetableChange.php',
    'app/Models/Period.php',
    'app/Models/Room.php',
    'app/Models/Homework.php',
    'app/Models/HomeworkStatus.php',
    'app/Models/Announcement.php',
    'app/Models/AnnouncementRecipient.php',
    'app/Models/StudentSubject.php',
    'app/Enums/TimetableChangeType.php',
    'app/Enums/AnnouncementType.php',
    'database/seeders/DatabaseSeeder.php',
    'database/seeders/AcademicSeeder.php',
    'database/seeders/PeopleSeeder.php',
    'database/seeders/ScoreSeeder.php',
    'app/Services/Timetable/TimetableLesson.php',
    'app/Services/Timetable/TimetableService.php',
    'tests/Feature/Timetable/TimetableServiceTest.php',
    'database/seeders/TimetableSeeder.php',
    # Nhom 2 cua The 7 (trang thoi khoa bieu)
    'app/Http/Controllers/StudentTimetableController.php',
    'resources/views/student/timetable.blade.php',
    'tests/Feature/Dashboard/StudentTimetableTest.php',
    'app/Services/Homework/HomeworkItem.php',
    'app/Services/Homework/HomeworkService.php',
    'tests/Feature/Homework/HomeworkServiceTest.php',
    'database/seeders/HomeworkSeeder.php',
    # Nhom 4 cua The 7 (trang bai tap)
    'app/Http/Controllers/StudentHomeworkController.php',
    'resources/views/student/homework.blade.php',
    'tests/Feature/Dashboard/StudentHomeworkTest.php',
    # Nhom 5 cua The 7 (thong bao khi cong bo diem)
    'app/Services/Announcements/AnnouncementItem.php',
    'app/Services/Announcements/AnnouncementService.php',
    'tests/Feature/Announcements/AnnouncementServiceTest.php',
    # Nhom 6 cua The 7 (trang thong bao that, nut da doc)
    'app/Http/Controllers/NotificationReadController.php',
    # Ngu canh hay phai xin lai (them o lan cap nhat 4 ngay 24/11/2026; file chua ton tai chi bi canh bao)
    'app/Models/School.php',
    'database/factories/SchoolFactory.php',
    'tests/TestCase.php',
    'app/Models/ActivityLog.php',
    'app/Models/ScoreAuditLog.php',
    'app/Enums/StudentStatus.php',
    'app/Enums/CommentOutcome.php',
    'config/security.php',
    'app/Providers/AppServiceProvider.php',
    'database/seeders/AnnouncementSeeder.php',
    # Thẻ 8 (Trợ lý AI): ngữ cảnh cần thiết; KHÔNG BAO GIỜ thêm .env vào đây (chứa khóa API)
    'app/Models/AiConversation.php',
    'app/Models/AiMessage.php',
    'app/Models/Setting.php',
    'config/services.php',
    'config/app.php',
    'bootstrap/app.php',
    'app/Enums/MessageRole.php',
    'config/ai.php',
    'app/Services/Ai/AiSettings.php',
    'tests/Feature/Ai/AiSettingsTest.php',
    'app/Services/Ai/StudentAiContext.php',
    'tests/Feature/Ai/StudentAiContextTest.php',
    'app/Services/Ai/AiChatMessage.php',
    'app/Services/Ai/AiException.php',
    'app/Services/Ai/AiClient.php',
    'app/Services/Ai/GeminiClient.php',
    'app/Services/Ai/FakeAiClient.php',
    'tests/Feature/Ai/GeminiClientTest.php',
    'tests/Feature/Ai/FakeAiClientTest.php',
    'app/Services/Ai/AiChatService.php',
    'tests/Feature/Ai/AiChatServiceTest.php',
    'tests/Feature/Authorization/StudentChatPolicyTest.php',
    'app/Http/Requests/Ai/SendAiMessageRequest.php',
    'app/Http/Controllers/StudentAiController.php',
    'resources/views/student/ai.blade.php',
    'tests/Feature/Dashboard/StudentAiTest.php',
    'app/Policies/SchoolPolicy.php',
    'app/Services/Ai/AiToggleService.php',
    'tests/Feature/Ai/AiToggleServiceTest.php',
    'app/Http/Requests/Admin/UpdateAiSettingsRequest.php',
    'app/Http/Controllers/Admin/AiSettingsController.php',
    'resources/views/admin/ai/index.blade.php',
    'tests/Feature/Ai/AdminAiSettingsTest.php',
    'database/seeders/AiSeeder.php',
    'config/import.php',
    'app/Services/Imports/StudentImportRow.php',
    'app/Services/Imports/StudentImportParser.php',
    'tests/Feature/Imports/StudentImportParserTest.php',
    'app/Services/Imports/StudentImportReport.php',
    'app/Services/Imports/StudentImportValidator.php',
    'tests/Feature/Imports/StudentImportValidatorTest.php',
    'app/Services/Imports/StudentImportResult.php',
    'app/Services/Imports/StudentImportService.php',
    'tests/Feature/Imports/StudentImportServiceTest.php',

    'app/Http/Requests/Admin/UploadStudentImportRequest.php',
    'app/Http/Controllers/Admin/StudentImportController.php',
    'resources/views/admin/students/import.blade.php',
    'tests/Feature/Imports/AdminStudentImportTest.php',
    'tests/Feature/Imports/AdminStudentImportConfirmTest.php',
    'app/Console/Commands/CleanImportTempFiles.php',
    'tests/Feature/Imports/CleanImportTempFilesTest.php',
    'tests/Feature/Deployment/ForceHttpsTest.php',
    'app/Services/Deployment/DeploymentChecker.php',
    'app/Console/Commands/CheckDeployment.php',
    'tests/Feature/Deployment/DeploymentCheckerTest.php',
    'tests/Feature/Deployment/CheckDeploymentCommandTest.php',
    'tests/Feature/Deployment/TrustedProxiesTest.php',
    'tests/Feature/Dashboard/StudentMenuAiTest.php',
    'app/Services/Dashboard/ScoreTableRow.php',
    'app/Services/Dashboard/CommentTableRow.php',
    'app/Services/Dashboard/StudentScoreTable.php',
    'app/Services/Dashboard/StudentScoreTableService.php',
    'tests/Feature/Dashboard/StudentScoreTableServiceTest.php',
    'app/Http/Controllers/StudentScoreController.php',
    'resources/views/student/scores.blade.php',
    'tests/Feature/Dashboard/StudentScoresTest.php',

    'config/backup.php',
    'app/Services/Backup/DatabaseBackupService.php',
    'app/Console/Commands/BackupDatabase.php',
    'tests/Feature/Deployment/BackupDatabaseTest.php',
    'routes/console.php',
    'composer.json',
    'phpunit.xml',
    '.env.example'
)

$migrations = @(Get-ChildItem 'database/migrations' -Filter '*.php' | Sort-Object Name | ForEach-Object { 'database/migrations/' + $_.Name })
$files = @($files) + $migrations

if ($GonNhe) {
    $files = @($files | Where-Object { $_ -notlike 'tests/*' -and $_ -notlike 'public/css/*' -and $_ -notlike 'database/migrations/*' })
}

$utf8 = New-Object System.Text.UTF8Encoding($false)
$commit = (git rev-parse --short HEAD).Trim()
$changed = @(git status --short).Count
$now = Get-Date -Format 'dd/MM/yyyy HH:mm'

$sb = New-Object System.Text.StringBuilder
[void]$sb.AppendLine('# CODE THAM KHAO (tu dong gop boi docs/tao-code-tham-khao.ps1, KHONG sua tay)')
[void]$sb.AppendLine('')
[void]$sb.AppendLine("Tao luc $now (gio may tinh), kho o commit $commit, so muc chua commit: $changed.")
if ($GonNhe) {
    [void]$sb.AppendLine('Ban nhe: KHONG co file test, CSS va migration. Can mau test hoac schema thi doc tren o cung.')
}
[void]$sb.AppendLine('Moi file code nam trong mot khung; dong "## FILE: duong/dan" ghi ro duong dan.')
[void]$sb.AppendLine('Day la ban chup: neu kho da co commit moi hon commit o tren thi doc lai tren o cung truoc khi sua.')
[void]$sb.AppendLine('')

$count = 0
foreach ($f in $files) {
    $path = Join-Path $root $f
    if (-not (Test-Path -LiteralPath $path)) {
        Write-Warning "Thieu file: $f"
        continue
    }
    $lang = 'php'
    if ($f.EndsWith('.css')) { $lang = 'css' }
    elseif ($f.EndsWith('.js')) { $lang = 'js' }
    elseif ($f.EndsWith('.json')) { $lang = 'json' }
    elseif ($f.EndsWith('.xml')) { $lang = 'xml' }
    elseif ($f.EndsWith('.example')) { $lang = 'ini' }
    $text = [System.IO.File]::ReadAllText($path, [System.Text.Encoding]::UTF8)
    [void]$sb.AppendLine("## FILE: $f")
    [void]$sb.AppendLine('````' + $lang)
    [void]$sb.AppendLine($text.TrimEnd())
    [void]$sb.AppendLine('````')
    [void]$sb.AppendLine('')
    $count++
}

$out = Join-Path $root 'storage\app\CODE_THAM_KHAO.md'
[System.IO.File]::WriteAllText($out, $sb.ToString(), $utf8)
$kb = [math]::Round((Get-Item -LiteralPath $out).Length / 1KB)
Write-Host "Da gop $count/$($files.Count) file, $kb KB -> $out"