Cập nhật lần cuối: **lần 1 ngày 30/11/2026**, trạng thái kho ở commit `66492e8` (code mới nhất là commit "The 10b nhom 2b"; Thẻ 1 đến 10b XONG; `php artisan db:backup` đã chạy thật thành công trên máy phát triển; đã thử khôi phục sao lưu: khớp 39/39 bảng và khớp số dòng `scores` (51.367), `students` (450); 605 test qua, 1991 assertion). **Việc kế tiếp: Thẻ 11 (làm lại giao diện), nên chia nhóm trước khi làm.** Nếu `git status --short` không sạch hoặc `git --no-pager log --oneline -5` có commit mới hơn thì bản này đã cũ.

## 2. Môi trường
- XAMPP cài ở `E:\Code\App\Xampp` (không phải `C:\xampp`): `mysql.exe` và `mysqldump.exe` nằm ở `E:\Code\App\Xampp\mysql\bin\`. `.env` đặt `BACKUP_MYSQLDUMP_PATH=E:\Code\App\Xampp\mysql\bin\mysqldump.exe`. Sau khi sửa `.env` chạy `php artisan config:clear`.

## 4. Chi tiết các thẻ đã thực hiện
### Thẻ 10 nhóm 4b
**Ngày 30/11/2026 `db:backup` đã chạy thật thành công** (tệp `.sql` khoảng 6,9 MB, có `CREATE TABLE`). Lỗi trước đó do `.env` trỏ `C:\xampp\...` trong khi XAMPP nằm ở `E:\Code\App\Xampp`; chỉ sửa `.env`, không đổi code. Đã nạp thử bản sao lưu vào CSDL riêng: khớp 39/39 bảng, khớp số dòng `scores` (51.367) và `students` (450); CSDL thử đã xóa.

## 7. Trạng thái kiểm thử & vận hành
### Thẻ 10 nhóm 4b
Đã chạy thật được ngày 30/11/2026; đã thử khôi phục thành công (khớp số bảng và số dòng `scores`, `students`).

## 11. Nhật ký cập nhật
- (30/11/2026, lần 1) Chỉ sửa `.env` và kiểm tra, không có code hay commit mới. `db:backup` chạy thật được (nguyên nhân: sai đường dẫn XAMPP). Thử khôi phục vào `hoc_tap_thpt_restore`: 39 bảng và số dòng `scores` (51.367), `students` (450) khớp bản gốc; đã xóa CSDL thử. Mảng `$files` của script gộp không cần thêm dòng. Thẻ 11 chưa có thiết kế; người dùng đã nghe đề xuất: thống nhất bộ thiết kế và layout chung trước, rồi áp lên trang học sinh, giáo viên, admin, cuối cùng mới thêm JavaScript hiệu ứng.