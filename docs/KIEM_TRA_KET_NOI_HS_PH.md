# Kiểm tra kết nối học sinh và phụ huynh

Đã sửa:
- Đổi tên hoặc mã học sinh không còn làm mất lịch sử tin nhắn, giáo viên vẫn trả lời được tin cũ.
- Kết quả đơn xin nghỉ giờ báo cho cả học sinh, không chỉ phụ huynh.

Test mới: `tests/Feature/StudentGuardianSyncTest.php`.


## Đợt 2

Đã sửa:
- Gỡ liên kết phụ huynh: xóa thông báo của em đó khỏi hộp thư phụ huynh cũ.
- Một con nghỉ học: không khóa phụ huynh còn con khác đang học hoặc đã tốt nghiệp. Đi học lại không mở tài khoản admin đã khóa tay.
- Duyệt đơn nghỉ: ngày đã điểm danh "không phép" chuyển thành "có phép".
- Sửa điểm danh: thông báo vắng sai được rút lại, không còn bị trùng.
- Hai con chung lớp: thông báo hiện tên cả hai, mỗi con một nút mở.

Lưu ý: dữ liệu đã sai từ trước không tự sửa. Phụ huynh đang bị khóa oan thì admin bấm "Mở lại".

Test mới: `tests/Feature/StudentGuardianFixTest.php`.
