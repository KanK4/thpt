# Việc 11: Học sinh nghỉ học không còn trong bảng nhập điểm (phần còn dở của Việc 10)

- Bảng nhập điểm của giáo viên chỉ hiện học sinh còn trong lớp (`left_at` rỗng); thao tác lưu điểm cho học sinh đã nghỉ bị chặn (404). Điểm cũ vẫn được giữ.
- Sửa: `ScoreSheetService`, `TeacherScoreController::abortUnlessInClass`, thêm 1 test trong `AdminStudentTest`.
- Chưa đổi: các phần thống kê, lịch sử điểm vẫn tính cả học sinh đã nghỉ (giữ số liệu cũ).
- Sửa cấu trúc: không.
