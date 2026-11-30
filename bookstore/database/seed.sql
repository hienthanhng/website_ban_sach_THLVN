-- Dữ liệu mẫu để cả nhóm có cùng dữ liệu test (giá và số liệu chỉ là mẫu).
USE bookstore;

INSERT INTO TheLoai (TenTheLoai) VALUES ('Văn học'), ('Kinh tế'), ('Thiếu nhi');

INSERT INTO Sach (TenSach, TacGia, GiaBan, GiaGoc, DanhGia, LuotXem, DaBan, MaTheLoai) VALUES
('[Tên sách 1]', '[Tác giả]',  90000, 120000, 4, 80, 10, 1),
('[Tên sách 2]', '[Tác giả]',  75000, NULL,   5, 70, 30, 1),
('[Tên sách 3]', '[Tác giả]', 110000, 140000, 4, 60, 20, 2),
('[Tên sách 4]', '[Tác giả]',  65000, NULL,   3, 50, 40, 2),
('[Tên sách 5]', '[Tác giả]',  85000, 100000, 4, 40,  5, 3),
('[Tên sách 6]', '[Tác giả]',  99000, NULL,   5, 30, 15, 3),
('[Tên sách 7]', '[Tác giả]', 130000, 160000, 4, 20, 25, 1),
('[Tên sách 8]', '[Tác giả]',  70000, NULL,   3, 10,  8, 2),
('[Tên sách 9]', '[Tác giả]',  95000, NULL,   4,  5,  2, 3);
