Cập nhật lần cuối: **lần 1 ngày 30/11/2026**, trạng thái kho ở commit `66492e8` (code mới nhất là commit "The 10b nhom 2b"; Thẻ 1 đến 10b XONG; `php artisan db:backup` đã chạy thật thành công trên máy phát triển; đã thử khôi phục sao lưu: khớp 39/39 bảng và khớp số dòng `scores` (51.367), `students` (450); 605 test qua, 1991 assertion). **Việc kế tiếp: Thẻ 11 (làm lại giao diện), nên chia nhóm trước khi làm.** Nếu `git status --short` không sạch hoặc `git --no-pager log --oneline -5` có commit mới hơn thì bản này đã cũ.

## Thẻ 10 - Triển khai chạy thật: XONG (nhóm 1 đến 4b; `db:backup` đã chạy thật và thử khôi phục thành công ngày 30/11/2026)

79. **Ngày 30/11/2026 chạy thật `php artisan db:backup` thành công** sau khi sửa `BACKUP_MYSQLDUMP_PATH` trong `.env` thành `E:\Code\App\Xampp\mysql\bin\mysqldump.exe` (XAMPP nằm ở ổ E, không phải `C:\xampp`).

83. (không có commit, chỉ sửa `.env` và kiểm tra ngày 30/11/2026) Xử lý lỗi `db:backup` chạy thật: `Test-Path` đường dẫn cũ ra False, tìm được `mysqldump.exe` ở `E:\Code\App\Xampp\mysql\bin\`, sửa `.env`, `php artisan config:clear`, rồi `db:backup` tạo `db-hoc_tap_thpt-20261130-200231.sql` (6.945.732 byte, có `CREATE TABLE`). Thử khôi phục: tạo CSDL `hoc_tap_thpt_restore`, nạp tệp bằng `cmd /c`, so số bảng 39/39 và số dòng `scores` 51.367, `students` 450, đều khớp; đã xóa CSDL thử. Không có code mới, test vẫn 605 qua.

## Lưu ý còn mở
- (Thẻ 10, 4b) `db:backup` chạy thật được và khôi phục thử khớp bản gốc (30/11/2026). Máy chủ thật phải đặt lại `BACKUP_MYSQLDUMP_PATH` theo đường dẫn của máy đó.

## Việc nên làm ngay khi chuyển sang tài khoản hoặc cuộc chat khác
3. Kiểm tra: dòng đầu ghi lần 1 ngày 30/11/2026; `CODE_THAM_KHAO.md` phải có `StudentScoresTest.php`. Người dùng gửi kết quả `git --no-pager log --oneline -3` và `git status --short` ngay trong câu mở đầu.