# Việc 12: Tệp Excel mẫu cho nhập học sinh và nhập thời khóa biểu

- Hai trang nhập có nút "Tải mẫu Excel" (.xlsx) và vẫn giữ "Tải mẫu CSV". Mẫu có dòng tiêu đề đúng chuẩn, 2 dòng ví dụ chữ xám, sheet "Hướng dẫn", sheet "DanhMuc".
- Mẫu học sinh: cột Lớp chọn từ các lớp của năm học hiện tại, Giới tính chọn Nam/Nữ, mã/tên/điện thoại báo lỗi nếu quá độ dài, mọi ô định dạng văn bản (không mất số 0 đầu).
- Mẫu thời khóa biểu: lớp, thứ, tiết, môn, giáo viên, phòng đều chọn từ danh sách lấy từ dữ liệu thật của trường.
- Hai trang nhập nhận thêm tệp .xlsx (đọc sheet đầu tiên, ngày kiểu Excel đổi thành dd/mm/yyyy), đổi sang CSV rồi dùng đúng bộ kiểm tra cũ.
- Sửa cấu trúc: không. Thêm `ImportTemplateBuilder`, `SpreadsheetCsvConverter`, 2 route `.../mau-excel`.
