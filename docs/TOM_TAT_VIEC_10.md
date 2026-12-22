# Việc 10: Học sinh lẻ (quản trị)

- Trang mới `/quan-tri/hoc-sinh`: thêm một học sinh (tự tạo tài khoản HS và PH, mật khẩu hiện một lần), tìm và lọc theo lớp, tình trạng, xuất CSV theo bộ lọc.
- Trang `/quan-tri/hoc-sinh/{id}/sua`: sửa họ tên, ngày sinh, giới tính, điện thoại (mã không đổi); cho nghỉ học (chuyển trường, thôi học) và cho đi học lại.
- Cho nghỉ học: rời lớp năm hiện tại, khóa 2 tài khoản, giữ nguyên điểm. Đổi lớp vẫn làm ở `/quan-tri/lop`.
- Chưa đổi: bảng nhập điểm của giáo viên vẫn hiện học sinh đã nghỉ trong lớp cũ.
- Sửa cấu trúc: thêm `app/Services/Students/`; thêm `StudentImportService::addOne`; trang Tổng quan quản trị chỉ đếm học sinh đang học.
