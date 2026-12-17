-- ============================================================================
-- CƠ SỞ DỮ LIỆU: WEBSITE BÁN SÁCH TRỰC TUYẾN (NHÓM 4 - ĐẠI HỌC QUY NHƠN)
-- Hệ quản trị CSDL: MySQL (InnoDB, utf8mb4_unicode_ci)
-- ============================================================================

DROP DATABASE IF EXISTS website_ban_sach;
CREATE DATABASE website_ban_sach
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE website_ban_sach;

-- ----------------------------------------------------------------------------
-- 1. Bảng TaiKhoan (Tài khoản người dùng: khách hàng, nhân viên, quản trị viên)
-- ----------------------------------------------------------------------------
CREATE TABLE TaiKhoan (
    MaTaiKhoan INT AUTO_INCREMENT PRIMARY KEY,
    TenDangNhap VARCHAR(50) NOT NULL UNIQUE,
    MatKhau VARCHAR(255) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    VaiTro ENUM('khach hang', 'nhan vien', 'quan tri vien') NOT NULL DEFAULT 'khach hang',
    TrangThai ENUM('hoat dong', 'bi khoa') NOT NULL DEFAULT 'hoat dong',
    LyDoKhoa TEXT NULL COMMENT 'Bổ sung theo nghiệp vụ khóa tài khoản bắt buộc ghi lý do',
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. Bảng KhachHang (Thông tin chi tiết khách hàng)
-- ----------------------------------------------------------------------------
CREATE TABLE KhachHang (
    MaKhachHang INT PRIMARY KEY,
    HoTen VARCHAR(100) NOT NULL,
    SoDienThoai VARCHAR(15) NULL,
    DiaChi VARCHAR(255) NULL,
    CONSTRAINT fk_khachhang_taikhoan FOREIGN KEY (MaKhachHang)
        REFERENCES TaiKhoan(MaTaiKhoan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. Bảng NhanVien (Thông tin chi tiết nhân viên)
-- ----------------------------------------------------------------------------
CREATE TABLE NhanVien (
    MaNhanVien INT PRIMARY KEY,
    HoTen VARCHAR(100) NOT NULL,
    SoDienThoai VARCHAR(15) NULL,
    NgayVaoLam DATE NULL,
    CONSTRAINT fk_nhanvien_taikhoan FOREIGN KEY (MaNhanVien)
        REFERENCES TaiKhoan(MaTaiKhoan) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. Bảng DanhMuc (Danh mục / Thể loại sách)
-- ----------------------------------------------------------------------------
CREATE TABLE DanhMuc (
    MaDanhMuc INT AUTO_INCREMENT PRIMARY KEY,
    TenDanhMuc VARCHAR(100) NOT NULL UNIQUE,
    MoTa TEXT NULL,
    TrangThai ENUM('hien thi', 'an') NOT NULL DEFAULT 'hien thi'
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. Bảng Sach (Thông tin sách)
-- Ghi chú nghiệp vụ: Bổ sung trạng thái duyệt sách (cho duyet, da duyet, bi tu choi)
-- và LyDoTuChoi theo đặc tả use case Duyệt sách của Quản trị viên.
-- ----------------------------------------------------------------------------
CREATE TABLE Sach (
    MaSach INT AUTO_INCREMENT PRIMARY KEY,
    TenSach VARCHAR(200) NOT NULL,
    TacGia VARCHAR(150) NULL,
    NhaXuatBan VARCHAR(150) NULL,
    NamXuatBan SMALLINT NULL,
    ISBN VARCHAR(20) NULL UNIQUE COMMENT 'Hỗ trợ tìm kiếm theo ISBN như mục tiêu bài toán',
    GiaBan DECIMAL(12,2) NOT NULL CHECK (GiaBan >= 0),
    SoLuongTon INT NOT NULL DEFAULT 0 CHECK (SoLuongTon >= 0),
    MoTa TEXT NULL,
    AnhBia VARCHAR(255) NULL,
    TrangThai ENUM('dang ban', 'ngung ban', 'an') NOT NULL DEFAULT 'dang ban',
    TrangThaiDuyet ENUM('cho duyet', 'da duyet', 'bi tu choi') NOT NULL DEFAULT 'cho duyet',
    LyDoTuChoi TEXT NULL,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    MaDanhMuc INT NOT NULL,
    CONSTRAINT fk_sach_danhmuc FOREIGN KEY (MaDanhMuc)
        REFERENCES DanhMuc(MaDanhMuc) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. Bảng DanhGia (Xếp hạng sao & bình luận sách của khách hàng đã mua)
-- ----------------------------------------------------------------------------
CREATE TABLE DanhGia (
    MaDanhGia INT AUTO_INCREMENT PRIMARY KEY,
    SoSao TINYINT NOT NULL CHECK (SoSao BETWEEN 1 AND 5),
    NoiDung TEXT NULL,
    NgayDanhGia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    MaSach INT NOT NULL,
    MaKhachHang INT NOT NULL,
    CONSTRAINT uq_danhgia_sach_khachhang UNIQUE (MaSach, MaKhachHang),
    CONSTRAINT fk_danhgia_sach FOREIGN KEY (MaSach)
        REFERENCES Sach(MaSach) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_danhgia_khachhang FOREIGN KEY (MaKhachHang)
        REFERENCES KhachHang(MaKhachHang) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. Bảng KhuyenMai (Mã giảm giá)
-- Ghi chú: Bổ sung MaDanhMuc (NULL = áp dụng toàn sàn) theo đặc tả "thể loại áp dụng"
-- ----------------------------------------------------------------------------
CREATE TABLE KhuyenMai (
    MaKhuyenMai INT AUTO_INCREMENT PRIMARY KEY,
    MaCode VARCHAR(30) NOT NULL UNIQUE,
    LoaiGiam ENUM('phan tram', 'so tien co dinh') NOT NULL,
    GiaTriGiam DECIMAL(12,2) NOT NULL CHECK (GiaTriGiam > 0),
    DonToiThieu DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (DonToiThieu >= 0),
    SoLuong INT NOT NULL DEFAULT 0 CHECK (SoLuong >= 0),
    NgayBatDau DATETIME NOT NULL,
    NgayKetThuc DATETIME NOT NULL,
    TrangThai ENUM('con hieu luc', 'het han', 'ngung') NOT NULL DEFAULT 'con hieu luc',
    MaDanhMuc INT NULL COMMENT 'NULL nếu áp dụng cho tất cả danh mục',
    CONSTRAINT chk_khuyenmai_ngay CHECK (NgayKetThuc >= NgayBatDau),
    CONSTRAINT fk_khuyenmai_danhmuc FOREIGN KEY (MaDanhMuc)
        REFERENCES DanhMuc(MaDanhMuc) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 8. Bảng GioHang (Giỏ hàng của khách hàng - quan hệ 1-1 với KhachHang)
-- ----------------------------------------------------------------------------
CREATE TABLE GioHang (
    MaGioHang INT AUTO_INCREMENT PRIMARY KEY,
    NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    MaKhachHang INT NOT NULL UNIQUE,
    CONSTRAINT fk_giohang_khachhang FOREIGN KEY (MaKhachHang)
        REFERENCES KhachHang(MaKhachHang) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 9. Bảng ChiTietGioHang (Chi tiết sách trong giỏ hàng)
-- ----------------------------------------------------------------------------
CREATE TABLE ChiTietGioHang (
    MaGioHang INT NOT NULL,
    MaSach INT NOT NULL,
    SoLuong INT NOT NULL CHECK (SoLuong > 0),
    PRIMARY KEY (MaGioHang, MaSach),
    CONSTRAINT fk_ctgh_giohang FOREIGN KEY (MaGioHang)
        REFERENCES GioHang(MaGioHang) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ctgh_sach FOREIGN KEY (MaSach)
        REFERENCES Sach(MaSach) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 10. Bảng DonHang (Đơn đặt hàng)
-- ----------------------------------------------------------------------------
CREATE TABLE DonHang (
    MaDonHang INT AUTO_INCREMENT PRIMARY KEY,
    NgayDat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TrangThai ENUM('cho xac nhan', 'da xac nhan', 'dang giao', 'hoan thanh', 'da huy') NOT NULL DEFAULT 'cho xac nhan',
    TrangThaiThanhToan ENUM('chua thanh toan', 'da thanh toan', 'da hoan tien') NOT NULL DEFAULT 'chua thanh toan',
    TenNguoiNhan VARCHAR(100) NOT NULL,
    SoDienThoaiNhan VARCHAR(15) NOT NULL,
    DiaChiGiao VARCHAR(255) NOT NULL,
    PhuongThucThanhToan ENUM('thanh toan khi nhan hang', 'chuyen khoan', 'vi dien tu') NOT NULL DEFAULT 'thanh toan khi nhan hang',
    TongTienHang DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (TongTienHang >= 0),
    TienGiam DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (TienGiam >= 0),
    PhiVanChuyen DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (PhiVanChuyen >= 0),
    TongThanhToan DECIMAL(12,2) NOT NULL DEFAULT 0 CHECK (TongThanhToan >= 0),
    GhiChu TEXT NULL,
    MaKhachHang INT NOT NULL,
    MaNhanVien INT NULL,
    MaKhuyenMai INT NULL,
    CONSTRAINT fk_donhang_khachhang FOREIGN KEY (MaKhachHang)
        REFERENCES KhachHang(MaKhachHang) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_donhang_nhanvien FOREIGN KEY (MaNhanVien)
        REFERENCES NhanVien(MaNhanVien) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_donhang_khuyenmai FOREIGN KEY (MaKhuyenMai)
        REFERENCES KhuyenMai(MaKhuyenMai) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 11. Bảng ChiTietDonHang (Chi tiết sách trong từng đơn hàng)
-- ----------------------------------------------------------------------------
CREATE TABLE ChiTietDonHang (
    MaDonHang INT NOT NULL,
    MaSach INT NOT NULL,
    SoLuong INT NOT NULL CHECK (SoLuong > 0),
    DonGia DECIMAL(12,2) NOT NULL CHECK (DonGia >= 0),
    ThanhTien DECIMAL(12,2) NOT NULL CHECK (ThanhTien >= 0),
    PRIMARY KEY (MaDonHang, MaSach),
    CONSTRAINT fk_ctdh_donhang FOREIGN KEY (MaDonHang)
        REFERENCES DonHang(MaDonHang) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ctdh_sach FOREIGN KEY (MaSach)
        REFERENCES Sach(MaSach) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 12. Bảng YeuCauDoiTra (Yêu cầu đổi / trả hàng của khách)
-- ----------------------------------------------------------------------------
CREATE TABLE YeuCauDoiTra (
    MaYeuCauDoiTra INT AUTO_INCREMENT PRIMARY KEY,
    LoaiYeuCau ENUM('doi hang', 'tra hang') NOT NULL,
    LyDo TEXT NOT NULL,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TrangThai ENUM('cho duyet', 'chap nhan', 'tu choi', 'hoan tat') NOT NULL DEFAULT 'cho duyet',
    NgayXuLy DATETIME NULL,
    GhiChuXuLy TEXT NULL,
    CongLaiKho BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'Đánh dấu có cộng lại tồn kho khi nhận lại hàng không',
    MaDonHang INT NOT NULL,
    MaNhanVien INT NULL,
    CONSTRAINT fk_doitra_donhang FOREIGN KEY (MaDonHang)
        REFERENCES DonHang(MaDonHang) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_doitra_nhanvien FOREIGN KEY (MaNhanVien)
        REFERENCES NhanVien(MaNhanVien) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 13. Bảng ChiTietYeuCauDoiTra (Chi tiết sách yêu cầu đổi / trả)
-- ----------------------------------------------------------------------------
CREATE TABLE ChiTietYeuCauDoiTra (
    MaYeuCauDoiTra INT NOT NULL,
    MaSach INT NOT NULL,
    SoLuong INT NOT NULL CHECK (SoLuong > 0),
    PRIMARY KEY (MaYeuCauDoiTra, MaSach),
    CONSTRAINT fk_ctdt_yeucau FOREIGN KEY (MaYeuCauDoiTra)
        REFERENCES YeuCauDoiTra(MaYeuCauDoiTra) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ctdt_sach FOREIGN KEY (MaSach)
        REFERENCES Sach(MaSach) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 14. Bảng YeuCauHoTro (Yêu cầu tư vấn và hỗ trợ khách hàng)
-- ----------------------------------------------------------------------------
CREATE TABLE YeuCauHoTro (
    MaYeuCauHoTro INT AUTO_INCREMENT PRIMARY KEY,
    TieuDe VARCHAR(200) NOT NULL,
    NoiDung TEXT NOT NULL,
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TrangThai ENUM('moi', 'dang xu ly', 'da phan hoi') NOT NULL DEFAULT 'moi',
    PhanHoi TEXT NULL,
    NgayPhanHoi DATETIME NULL,
    MaKhachHang INT NOT NULL,
    MaNhanVien INT NULL,
    MaSach INT NULL,
    CONSTRAINT fk_hotro_khachhang FOREIGN KEY (MaKhachHang)
        REFERENCES KhachHang(MaKhachHang) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_hotro_nhanvien FOREIGN KEY (MaNhanVien)
        REFERENCES NhanVien(MaNhanVien) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_hotro_sach FOREIGN KEY (MaSach)
        REFERENCES Sach(MaSach) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 15. Bảng PhieuKho (Phiếu nhập kho, phiếu xuất kho, phiếu kiểm kê)
-- ----------------------------------------------------------------------------
CREATE TABLE PhieuKho (
    MaPhieu INT AUTO_INCREMENT PRIMARY KEY,
    LoaiPhieu ENUM('nhap kho', 'xuat kho', 'kiem ke') NOT NULL,
    NgayLap DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    NhaCungCap VARCHAR(150) NULL COMMENT 'Chỉ dùng cho phiếu nhập kho',
    LyDo VARCHAR(255) NULL COMMENT 'Chỉ dùng cho phiếu xuất kho',
    TongTien DECIMAL(14,2) NULL COMMENT 'Chỉ dùng cho phiếu nhập kho',
    GhiChu TEXT NULL,
    MaNhanVien INT NOT NULL,
    MaDonHang INT NULL COMMENT 'Chỉ dùng cho phiếu xuất giao hàng',
    CONSTRAINT fk_phieukho_nhanvien FOREIGN KEY (MaNhanVien)
        REFERENCES NhanVien(MaNhanVien) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_phieukho_donhang FOREIGN KEY (MaDonHang)
        REFERENCES DonHang(MaDonHang) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 16. Bảng ChiTietPhieuKho (Chi tiết từng đầu sách trong phiếu kho)
-- ----------------------------------------------------------------------------
CREATE TABLE ChiTietPhieuKho (
    MaPhieu INT NOT NULL,
    MaSach INT NOT NULL,
    SoLuong INT NULL CHECK (SoLuong > 0),
    DonGia DECIMAL(12,2) NULL CHECK (DonGia >= 0),
    SoLuongHeThong INT NULL CHECK (SoLuongHeThong >= 0),
    SoLuongThucTe INT NULL CHECK (SoLuongThucTe >= 0),
    ChenhLech INT NULL,
    GhiChu VARCHAR(255) NULL,
    PRIMARY KEY (MaPhieu, MaSach),
    CONSTRAINT fk_ctpk_phieukho FOREIGN KEY (MaPhieu)
        REFERENCES PhieuKho(MaPhieu) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ctpk_sach FOREIGN KEY (MaSach)
        REFERENCES Sach(MaSach) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- TRIGGER TỰ ĐỘNG CẬP NHẬT TỒN KHO & TÍNH TOÁN DỮ LIỆU
-- ============================================================================
DELIMITER $$

-- 1. Tự động cập nhật SoLuongTon của bảng Sach khi thêm dòng vào ChiTietPhieuKho
CREATE TRIGGER trg_after_insert_chitietphieukho
AFTER INSERT ON ChiTietPhieuKho
FOR EACH ROW
BEGIN
    DECLARE v_loai VARCHAR(20);
    SELECT LoaiPhieu INTO v_loai FROM PhieuKho WHERE MaPhieu = NEW.MaPhieu;

    IF v_loai = 'nhap kho' THEN
        UPDATE Sach
        SET SoLuongTon = SoLuongTon + IFNULL(NEW.SoLuong, 0)
        WHERE MaSach = NEW.MaSach;
    ELSEIF v_loai = 'xuat kho' THEN
        UPDATE Sach
        SET SoLuongTon = GREATEST(0, SoLuongTon - IFNULL(NEW.SoLuong, 0))
        WHERE MaSach = NEW.MaSach;
    ELSEIF v_loai = 'kiem ke' THEN
        UPDATE Sach
        SET SoLuongTon = IFNULL(NEW.SoLuongThucTe, SoLuongTon)
        WHERE MaSach = NEW.MaSach;
    END IF;
END$$

-- 2. Tự động tính ThanhTien trước khi thêm ChiTietDonHang
CREATE TRIGGER trg_before_insert_chitietdonhang
BEFORE INSERT ON ChiTietDonHang
FOR EACH ROW
BEGIN
    SET NEW.ThanhTien = NEW.SoLuong * NEW.DonGia;
END$$

-- 3. Tự động cập nhật TongThanhToan trên bảng DonHang
CREATE TRIGGER trg_before_insert_donhang
BEFORE INSERT ON DonHang
FOR EACH ROW
BEGIN
    SET NEW.TongThanhToan = GREATEST(0, NEW.TongTienHang - NEW.TienGiam + NEW.PhiVanChuyen);
END$$

CREATE TRIGGER trg_before_update_donhang
BEFORE UPDATE ON DonHang
FOR EACH ROW
BEGIN
    SET NEW.TongThanhToan = GREATEST(0, NEW.TongTienHang - NEW.TienGiam + NEW.PhiVanChuyen);
END$$

DELIMITER ;

-- ============================================================================
-- DỮ LIỆU MẪU (SEED DATA) PHỤC VỤ KIỂM THỬ HỆ THỐNG
-- Mật khẩu mẫu bên dưới đại diện cho chuỗi hash (ví dụ password_hash('123456', PASSWORD_BCRYPT))
-- ============================================================================

-- 1. Tài khoản (1 Quản trị viên, 2 Nhân viên, 3 Khách hàng)
INSERT INTO TaiKhoan (TenDangNhap, MatKhau, Email, VaiTro, TrangThai) VALUES
('admin_hien', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hien.admin@nhasachqnu.vn', 'quan tri vien', 'hoat dong'),
('nv_lananh',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lananh.nv@nhasachqnu.vn', 'nhan vien', 'hoat dong'),
('nv_hung',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hung.nv@nhasachqnu.vn', 'nhan vien', 'hoat dong'),
('kh_quyen',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tuquyen@gmail.com', 'khach hang', 'hoat dong'),
('kh_thinh',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'congthinh@gmail.com', 'khach hang', 'hoat dong'),
('kh_minh',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'minhnguyen@gmail.com', 'khach hang', 'hoat dong');

-- 2. Nhân viên (MaNhanVien khớp với MaTaiKhoan 2, 3)
INSERT INTO NhanVien (MaNhanVien, HoTen, SoDienThoai, NgayVaoLam) VALUES
(2, 'Nguyễn Lữ Lan Anh', '0912345678', '2026-01-15'),
(3, 'Nguyễn Thành Hưng', '0987654321', '2026-02-01');

-- 3. Khách hàng (MaKhachHang khớp với MaTaiKhoan 4, 5, 6)
INSERT INTO KhachHang (MaKhachHang, HoTen, SoDienThoai, DiaChi) VALUES
(4, 'Nguyễn Thị Tú Quyên', '0905111222', '170 An Dương Vương, TP. Quy Nhơn, Bình Định'),
(5, 'Đặng Công Thịnh', '0905333444', '45 Nguyễn Tất Thành, TP. Quy Nhơn, Bình Định'),
(6, 'Trần Hoàng Minh', '0905555666', '12 Lê Hồng Phong, TP. Quy Nhơn, Bình Định');

-- 4. Danh mục sách
INSERT INTO DanhMuc (TenDanhMuc, MoTa, TrangThai) VALUES
('Văn học', 'Tiểu thuyết, truyện ngắn, thơ ca trong nước và quốc tế', 'hien thi'),
('Công nghệ thông tin', 'Giáo trình lập trình, mạng máy tính, cơ sở dữ liệu, DevOps', 'hien thi'),
('Kinh tế - Quản trị', 'Sách khởi nghiệp, quản trị kinh doanh, tài chính cá nhân', 'hien thi'),
('Kỹ năng sống', 'Phát triển bản thân, kỹ năng làm việc nhóm và giao tiếp', 'hien thi'),
('Thiếu nhi', 'Truyện tranh, sách giáo dục cho trẻ em', 'an');

-- 5. Sách (Lưu ý: SoLuongTon khởi tạo = 0 để phiếu nhập kho bên dưới tự cộng qua Trigger)
INSERT INTO Sach (TenSach, TacGia, NhaXuatBan, NamXuatBan, ISBN, GiaBan, SoLuongTon, MoTa, AnhBia, TrangThai, TrangThaiDuyet, MaDanhMuc) VALUES
('Dế Mèn Phiêu Lưu Ký', 'Tô Hoài', 'NXB Kim Đồng', 2022, '9786042234511', 65000.00, 0, 'Tác phẩm văn học thiếu nhi kinh điển của nhà văn Tô Hoài.', 'uploads/de-men.jpg', 'dang ban', 'da duyet', 1),
('Clean Code - Mã Sạch', 'Robert C. Martin', 'NXB Dân Trí', 2023, '9780132350884', 320000.00, 0, 'Cẩm nang viết mã nguồn sạch và bảo trì phần mềm chuyên nghiệp.', 'uploads/clean-code.jpg', 'dang ban', 'da duyet', 2),
('Hệ Quản Trị Cơ Sở Dữ Liệu MySQL', 'Nhiều tác giả', 'NXB Đại Học Quốc Gia', 2024, '9786047389123', 145000.00, 0, 'Giáo trình thiết kế CSDL quan hệ và tối ưu truy vấn SQL.', 'uploads/mysql-db.jpg', 'dang ban', 'da duyet', 2),
('Đắc Nhân Tâm', 'Dale Carnegie', 'NXB Tổng Hợp TP.HCM', 2023, '9786045889412', 86000.00, 0, 'Nghệ thuật thu phục lòng người và giao tiếp hiệu quả.', 'uploads/dac-nhan-tam.jpg', 'dang ban', 'da duyet', 4),
('Khởi Nghiệp Tinh Gọn', 'Eric Ries', 'NXB Thế Giới', 2022, '9786047745128', 135000.00, 0, 'Phương pháp xây dựng sản phẩm và doanh nghiệp khởi nghiệp hiệu quả.', 'uploads/lean-startup.jpg', 'dang ban', 'cho duyet', 3);

-- 6. Phiếu nhập kho & Chi tiết phiếu nhập (Trigger sẽ tự cộng SoLuongTon vào bảng Sach)
INSERT INTO PhieuKho (LoaiPhieu, NhaCungCap, TongTien, GhiChu, MaNhanVien) VALUES
('nhap kho', 'Công ty Phát hành Sách Fahasa', 15460000.00, 'Nhập hàng đợt 1 tháng 10/2026', 2);

INSERT INTO ChiTietPhieuKho (MaPhieu, MaSach, SoLuong, DonGia) VALUES
(1, 1, 50, 45000.00),
(1, 2, 20, 240000.00),
(1, 3, 30, 105000.00),
(1, 4, 40, 60000.00),
(1, 5, 15, 95000.00);

-- 7. Khuyến mãi
INSERT INTO KhuyenMai (MaCode, LoaiGiam, GiaTriGiam, DonToiThieu, SoLuong, NgayBatDau, NgayKetThuc, TrangThai, MaDanhMuc) VALUES
('QNU2026', 'phan tram', 10.00, 150000.00, 100, '2026-10-01 00:00:00', '2026-12-31 23:59:59', 'con hieu luc', NULL),
('GIAM20K', 'so tien co dinh', 20000.00, 100000.00, 50, '2026-10-01 00:00:00', '2026-11-30 23:59:59', 'con hieu luc', 2);

-- 8. Giỏ hàng & Chi tiết giỏ hàng
INSERT INTO GioHang (MaKhachHang) VALUES (4), (5);
INSERT INTO ChiTietGioHang (MaGioHang, MaSach, SoLuong) VALUES
(1, 2, 1),
(1, 3, 2);

-- 9. Đơn hàng & Chi tiết đơn hàng
INSERT INTO DonHang (TrangThai, TrangThaiThanhToan, TenNguoiNhan, SoDienThoaiNhan, DiaChiGiao, PhuongThucThanhToan, TongTienHang, TienGiam, PhiVanChuyen, GhiChu, MaKhachHang, MaNhanVien, MaKhuyenMai) VALUES
('hoan thanh', 'da thanh toan', 'Nguyễn Thị Tú Quyên', '0905111222', '170 An Dương Vương, TP. Quy Nhơn, Bình Định', 'chuyen khoan', 465000.00, 46500.00, 15000.00, 'Giao giờ hành chính', 4, 2, 1),
('cho xac nhan', 'chua thanh toan', 'Đặng Công Thịnh', '0905333444', '45 Nguyễn Tất Thành, TP. Quy Nhơn, Bình Định', 'thanh toan khi nhan hang', 151000.00, 0.00, 15000.00, NULL, 5, NULL, NULL);

INSERT INTO ChiTietDonHang (MaDonHang, MaSach, SoLuong, DonGia) VALUES
(1, 2, 1, 320000.00),
(1, 3, 1, 145000.00),
(2, 1, 1, 65000.00),
(2, 4, 1, 86000.00);

-- 10. Đánh giá sách (Khách hàng 4 đánh giá sách đã mua ở đơn 1)
INSERT INTO DanhGia (SoSao, NoiDung, MaSach, MaKhachHang) VALUES
(5, 'Sách in đẹp, nội dung cực kỳ hữu ích cho sinh viên CNTT!', 2, 4),
(4, 'Giải thích dễ hiểu, ví dụ SQL thực tế.', 3, 4);

-- 11. Yêu cầu hỗ trợ
INSERT INTO YeuCauHoTro (TieuDe, NoiDung, TrangThai, PhanHoi, NgayPhanHoi, MaKhachHang, MaNhanVien, MaSach) VALUES
('Tư vấn sách học Database', 'Cho mình hỏi cuốn MySQL có kèm bài tập thực hành không ạ?', 'da phan hoi', 'Chào bạn, sách có đầy đủ bài tập từ cơ bản đến nâng cao kèm đáp án nhé!', NOW(), 4, 3, 3);
