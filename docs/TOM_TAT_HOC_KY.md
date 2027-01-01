# Thống nhất học kỳ cho học sinh và phụ huynh

Mặc định mọi trang lấy học kỳ đã bắt đầu gần nhất theo ngày admin đặt (`SemesterResolver::current`).
Kỳ đó chưa có điểm thì trang vẫn hiện đúng tên kỳ, phần điểm để trống; vẫn chọn được kỳ cũ.

Sửa: `SemesterResolver`, `DashboardService`, `StudentResultService`, `StudentScoreController`,
`StudentGoalController` và 3 file test trong `tests/Feature/Dashboard`.
