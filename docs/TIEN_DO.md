# TIẾN ĐỘ DỰ ÁN

Cập nhật lần cuối: 15/10/2026. Cập nhật file này sau mỗi mốc rồi commit (và tải lại lên kho kiến thức của dự án Claude).

## Đã xong (kèm mã commit)
1. `fb36497` Tạo CSDL 33 bảng, `config/grading.php`, enum `Role`.
2. `39ed399` Khung giao diện học sinh bằng Blade, trang Tổng quan dùng dữ liệu mẫu (route tạm `/demo/tong-quan`).
3. `a1ddbae` Thay `User`, `UserFactory`, `DatabaseSeeder` mặc định; thêm `School`, `Student`, `Teacher`.
4. `1e3352b` Thêm 27 Model, 9 Enum, lệnh `dev:check-models` (31 Model đều đọc được CSDL).
5. `3637c97` Seeder dữ liệu mẫu (450 học sinh, 30 giáo viên, 51.362 điểm).
6. `22a3785` `GradeCalculator` (số nguyên, 10 test qua), `ScoreSeeder` dùng `GradeCalculator`.
7. `a931e2e` CSDL test riêng `hoc_tap_thpt_test`, chốt chặn trong `tests/TestCase.php`, 3 test nền qua (kể cả ràng buộc điểm 0 đến 10 ở tầng CSDL).

## Đang làm: Thẻ 1 - Đăng nhập và phân quyền
- Gói đăng nhập (`hoc-tap-thpt-dang-nhap.zip`) **đã chép vào dự án nhưng CHƯA chạy test và CHƯA commit**. Gồm: `LoginService`, `LoginController`, `LoginRequest`, `config/security.php`, trang đăng nhập, trang chủ tạm `home`, `routes/web.php` mới (guest/auth, throttle 10 lần/phút), `tests/Feature/Auth/LoginTest.php` (11 test).
- Việc tiếp theo ngay: chạy `php artisan test --filter=LoginTest`, dán kết quả, sửa lỗi nếu có, rồi commit.

## Việc kế tiếp của Thẻ 1
- Sửa hoặc xóa `tests/Feature/ExampleTest.php` mặc định: nó kỳ vọng `/` trả về 200, nhưng nay `/` chuyển hướng về đăng nhập nên test này sẽ lỗi khi chạy toàn bộ bộ test.
- Buộc đổi mật khẩu lần đầu (cột `must_change_password`).
- Middleware kiểm tra vai trò + Policy chặn truy cập chéo; test chứng minh học sinh không xem được dữ liệu của bạn khác, phụ huynh chỉ xem con mình.
- Bỏ route tạm `/demo/tong-quan` (hiện chưa phân quyền) khi đã có trang thật.

## Các thẻ nhiệm vụ sau (mỗi thẻ một cuộc chat riêng)
2. Nhập điểm của giáo viên (chỉ môn/lớp được phân công).
3. Công bố điểm (nháp sang đã công bố, ghi `score_audit_logs`, khóa điểm theo học kỳ).
4. Trang Tổng quan dùng số liệu thật (thay `DemoDashboardData` bằng `DashboardService`, dùng `GradeCalculator`).
5. Phân tích học tập và cảnh báo.
6. Mục tiêu học tập và điểm tổ hợp.
7. Thời khóa biểu, bài tập, thông báo (cần thêm dữ liệu mẫu).
8. Trợ lý AI (chỉ đọc điểm đã công bố; có công tắc bật/tắt).
9. Admin: nhập danh sách học sinh từ Excel/CSV.
10. Triển khai chạy thật (máy chủ, HTTPS, CSDL riêng, sao lưu, `APP_DEBUG=false`).

## Lưu ý còn mở
- Mọi code do AI viết chưa từng được AI chạy thử; chỉ tin kết quả người dùng đã chạy.
- Các mục "chưa kiểm chứng" ở `BOI_CANH.md` mục 7 cần được xác nhận trước khi coi là chốt.
