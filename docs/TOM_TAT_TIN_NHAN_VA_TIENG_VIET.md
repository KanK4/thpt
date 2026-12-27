# Việt hóa, trả lời tin nhắn, thông báo đúng con

- Việt hóa: thư mục lang mới, config/app.php đặt cố định locale = vi.
- Trả lời tin nhắn: TeacherReplyController, nút trên trang Thông báo của giáo viên, mục "Giáo viên trả lời" ở trang Nhắn giáo viên.
- Đúng con: MIGRATION thêm announcements.student_id. Cần chạy php artisan migrate.
- Thông báo riêng tạo trước khi migrate không gắn con.
