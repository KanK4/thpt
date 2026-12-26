# Mục 3 đến 11

Mục 1 và 2 đã có sẵn trong 2 commit mới nhất, không sửa thêm.

| Mục | Làm gì | Đổi cấu trúc ở đâu |
|---|---|---|
| 3 | Admin có nút mở hồ sơ học tập | Nút "Học tập" trong danh sách học sinh, 4 nút đầu trang sửa học sinh; layouts/student có thanh "Đang xem với quyền quản trị", ẩn chuông với admin |
| 4 | Điểm nháp theo lớp, môn, giáo viên | Khối mở rộng trong từng học kỳ ở trang Khóa điểm |
| 5 | Trang /quan-tri/chuyen-can | Trang, controller, route và mục menu mới |
| 6 | Thu hồi điểm thì báo học sinh, phụ huynh (không kèm điểm, lý do) | ScorePublishService; đổi 1 test cũ |
| 7 | Thông báo đổi lịch có nút "Xem lịch dạy" | notifications/index |
| 8 | Thẻ giáo viên chủ nhiệm (gọi, nhắn, sao chép số) | Thêm thẻ ở Tổng quan và Đơn xin nghỉ |
| 9 | Phụ huynh nhắn giáo viên, thấy đã xem hay chưa | Trang và menu "Nhắn giáo viên"; tin đến trang Thông báo của giáo viên |
| 10 | Một tài khoản phụ huynh cho nhiều con | MIGRATION mới bỏ unique students.parent_user_id; thanh chọn con; User::child(); form gắn/gỡ ở trang Phụ huynh |
| 11 | Học sinh đánh dấu đã làm bài | Nút và thanh tiến độ ở trang Bài tập |

Sửa thêm lỗi cũ: trên điện thoại, bảng dài ở trang quản trị bị ẩn hoàn toàn (public/js/admin.js).

Lưu ý:
- Phải chạy `php artisan migrate` trước khi `php artisan serve`.
- Giáo viên chưa trả lời được ngay trong web, chỉ nhận tin.
- Phụ huynh 2 con: nút trong trang Thông báo mở theo con đang xem gần nhất.
