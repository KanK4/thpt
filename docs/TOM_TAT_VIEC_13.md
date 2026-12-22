# Việc 13: Danh mục môn học, tiết học, phòng học (quản trị)

- Lý do: trước đây chỉ dữ liệu mẫu mới có môn, tiết, phòng; trường thật không có chỗ tạo nên không xếp được thời khóa biểu và nhập điểm.
- Trang mới `/quan-tri/danh-muc` (menu nhóm "Danh mục"): thêm, sửa, xóa môn học (mã, tên, loại, tự chọn, số tiết cả năm khối 10, 11, 12), tiết học (số tiết, giờ bắt đầu và kết thúc), phòng học (tên, sức chứa).
- Nút "Nạp bộ mẫu THPT": thêm 12 môn chuẩn, 10 tiết, 5 tổ hợp (A00, A01, B00, C00, D01) còn thiếu; không sửa cái đã có.
- Xóa mục đang dùng (đã xếp tiết, có điểm, nằm trong tổ hợp) bị từ chối kèm lý do. Xóa phòng thì tiết đã xếp thành "chưa xếp phòng".
- Mã môn không đổi được sau khi tạo.
- Sửa cấu trúc: không. Thêm SchoolPolicy::manageCatalog, ActivityAction::CatalogChanged, CatalogService, CatalogController, cuối admin.css.
