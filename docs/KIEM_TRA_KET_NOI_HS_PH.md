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

## Đợt 3

Đã sửa:
- Sửa hoặc xóa báo lịch chưa qua ngày: học sinh và phụ huynh được báo.
- Phụ huynh đăng nhập mặc định vào con đang học, không vào con đã nghỉ.
- Gửi đơn nghỉ: học sinh được báo. Rút đơn: giáo viên chủ nhiệm và học sinh được báo.
- Bỏ chốt rèn luyện: gia đình được báo.
- Xếp lại thời khóa biểu tuần của học kỳ đang diễn ra: gia đình được báo (mỗi lớp tối đa 1 thông báo mỗi ngày).

Test mới: `tests/Feature/FamilyNoticeTest.php`. Hai test báo lịch cũ được cập nhật theo hành vi mới.

## Đợt 4

Đã sửa:
- Chuyển lớp: báo học sinh và phụ huynh.
- Sửa nhận xét chủ nhiệm sau khi chốt, viết hoặc sửa nhận xét môn: báo gia đình (cùng tiêu đề trong ngày chỉ giữ bản mới).
- Nhập thời khóa biểu từ file: chỉ báo lớp thật sự thay đổi.
