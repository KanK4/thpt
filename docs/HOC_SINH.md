# Kế hoạch phần HỌC SINH / PHỤ HUYNH

Lập ngày 21/12/2026. Dựa trên mã trong kho (commit a369d0e) và 4 ảnh trang Tổng quan.
Chưa sửa code nào. Mỗi lần làm một phần theo mã (ví dụ: "làm A1"), tối đa 5-6 file.

## Giữ nguyên khi sửa
- Màu, font, bo góc, dấu phẩy thập phân, chế độ tối, giảm chuyển động, bàn phím và aria.
- Tắt JavaScript trang vẫn dùng được. Phụ huynh chỉ xem.
- Chỉ hiện điểm đã công bố.
- Đổi HTML thì sửa test HTTP liên quan. Phần nào đổi cấu trúc được ghi "[Đổi cấu trúc]".

## A. Khung chung
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| A1 | [Đổi cấu trúc] Menu chia nhóm: Học tập, Kế hoạch, Khác. Nhãn dài rút thành "Bài tập & KT" để không xuống 2 dòng. Thanh trên có nền và viền rõ khi cuộn (ảnh 2, 4: nội dung trông như bị cắt). Tiêu đề và bộ lọc thẳng hàng. | layouts/student.blade.php, student.css, ui.js |
| A2 | [Đổi cấu trúc] Điện thoại: thanh dưới còn 4 mục chính và nút "Thêm" (hiện phải vuốt ngang 9 mục và Đăng xuất). iPad: menu biểu tượng có tên khi rê chuột ở mọi trang (hiện mã này chỉ nằm ở JS Tổng quan). | layouts/student.blade.php, student.css, ui.js |
| A3 | Hiệu ứng chung: thẻ hiện dần, số đếm lên, thanh tiến độ chạy, trạng thái rê chuột. | student-fx.js (mới), student.css, layout |

## B. Tổng quan
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| B1 | Thêm dải "Hôm nay": tiết đang học hoặc tiết kế tiếp, bài sắp đến hạn, thông báo chưa đọc. Làm gọn 3 thẻ chỉ số. | dashboard.blade.php, DashboardService, student.css, test |
| B2 | Lịch hôm nay: bỏ thanh cuộn lồng trong thẻ, tên môn dài hiện đủ 2 dòng (ảnh 1), đánh dấu tiết đang học. Biểu đồ cân chiều cao với lịch. | dashboard.blade.php, student-dashboard.js, student.css |
| B3 | [Đổi cấu trúc] 3 thẻ Rèn luyện, Chuyên cần, Nhận xét đang dài và gần trống (ảnh 4): gộp thành một hàng tóm tắt, chi tiết chuyển sang trang ở mục C và D. Làm sau C và D. | dashboard.blade.php, 2 partial, student.css, test |

## C. Kết quả & nhận xét (trang MỚI)
Thiếu hiện tại: giáo viên bộ môn viết nhận xét nhưng học sinh và phụ huynh không xem được; học sinh cũng không thấy xếp loại học tập.

| Mã | Phần cần làm | File chính |
|----|--------------|------------|
| C1 | Service gom xếp loại học tập (dùng AcademicClassifier), rèn luyện, nhận xét chủ nhiệm, nhận xét môn. Chỉ công khai khi kết quả rèn luyện đã chốt. | service mới, test |
| C2 | Trang theo học kỳ, thêm mục menu. | controller, view, route, layout, student.css, test |

## D. Chuyên cần (trang MỚI)
| Mã | Phần cần làm | File chính |
|----|--------------|------------|
| D1 | Toàn bộ lịch sử vắng và muộn (theo ngày, theo tiết), tổng theo tháng, lọc theo loại. | controller, view, route, service, test |

## E. Điểm học tập
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| E1 | [Đổi cấu trúc] Điện thoại: mỗi môn một thẻ mở ra được thay cho bảng cuộn ngang. Thêm mức tăng giảm so với kỳ trước, tìm và sắp xếp môn. | scores.blade.php, controller, student-scores.js (mới), student.css, test |
| E2 | Tính thử "cần bao nhiêu điểm cuối kỳ để đạt mục tiêu" (chỉ tính thử, không lưu, hệ số lấy từ cấu hình). | service, view, JS, test |
| E3 | Phiếu điểm để in hoặc lưu PDF, tải CSV. | controller, view in, route, test |

## F. Phân tích
| Mã | Phần cần làm | File chính |
|----|--------------|------------|
| F1 | Biểu đồ so sánh các môn, môn mạnh và môn yếu. Hiện trang chỉ có cảnh báo. | analysis.blade.php, controller, student-analysis.js (mới), test |
| F2 | Xu hướng từng môn qua các học kỳ. | như F1 |

## G. Thời khóa biểu
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| G1 | Đánh dấu tiết đang học, mỗi môn một màu, điện thoại xem theo từng ngày (vuốt đổi ngày), bản in. | timetable.blade.php, student.css, student-timetable.js (mới) |

## H. Lịch bài tập & kiểm tra
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| H1 | Đếm ngược "còn N ngày", lọc theo loại và môn, làm nổi bài kiểm tra. | homework.blade.php, JS mới, student.css, test |
| H2 | Học sinh tự đánh dấu "Đã chuẩn bị" (dùng lại bảng homework_statuses). | controller, route, service, view, test |
| H3 | Chế độ xem lịch theo tháng. | view, controller, test |

## I. Mục tiêu
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| I1 | Trang chỉ hiện con số mục tiêu: thêm điểm hiện tại, thanh tiến độ, còn thiếu bao nhiêu, trạng thái đã đạt (dùng GoalProgressService). | goals.blade.php, controller, student.css, test |

## J. Tổ hợp xét tuyển
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| J1 | Trang chưa hiện điểm từng môn: thêm thanh điểm từng môn, so sánh các tổ hợp, đánh dấu tổ hợp cao nhất. | combinations.blade.php, student.css, test |

## K. Thông báo
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| K1 | Xem được thông báo cũ (hiện chỉ 20 tin gần nhất), lọc theo loại, tìm kiếm. Không làm hỏng giao diện giáo viên và quản trị vì dùng chung view. | NotificationController, AnnouncementService, view, test |

## L. Trợ lý AI
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| L1 | Nút chép câu trả lời, gợi ý câu hỏi tiếp theo, điện thoại đưa lịch sử vào bảng trượt. | ai.blade.php, student-ai.js, student.css, test |

## M. Cá nhân
| Mã | Phần cần sửa | File chính |
|----|--------------|------------|
| M1 | Thêm ngày sinh, giới tính, số điện thoại, giáo viên chủ nhiệm; thanh báo độ mạnh mật khẩu. | profile/show.blade.php, ProfileController, JS, test |

## N. Đơn xin nghỉ (làm cuối, có đụng phần giáo viên)
| Mã | Phần cần làm | File chính |
|----|--------------|------------|
| N1 | Bảng mới và service gửi đơn (phụ huynh gửi, học sinh xem). | migration, model, service, test |
| N2 | Trang phụ huynh và học sinh. | controller, view, route, test |
| N3 | Giáo viên chủ nhiệm duyệt đơn. | controller, view, route, test |

## Thứ tự đề xuất
A1, A2, A3, I1, J1, B1, B2, C1, C2, D1, B3, E1, E2, E3, F1, F2, G1, H1, H2, H3, K1, L1, M1, N1, N2, N3.

Lưu ý: các nhận xét về điện thoại và iPad dựa trên đọc CSS, chưa xem trên thiết bị.
