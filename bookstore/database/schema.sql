-- Cấu trúc CSDL (theo biểu đồ lớp thực thể). Chạy file này TRƯỚC seed.sql.
-- Hiện mới có các bảng cần cho trang chủ + đăng ký/đăng nhập; các bảng còn lại
-- (NhanVien, QuanTriVien, DonHang, ChiTietDonHang, PhieuKho, ChiTietPhieuKho,
--  MaGiamGia, YeuCauHoTro) thêm bằng file trong database/migrations/.

CREATE DATABASE IF NOT EXISTS bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookstore;

CREATE TABLE TaiKhoan (
    MaTaiKhoan INT AUTO_INCREMENT PRIMARY KEY,
    Email      VARCHAR(150) NOT NULL UNIQUE,
    MatKhau    VARCHAR(255) NOT NULL,              -- lưu bằng password_hash()
    VaiTro     ENUM('khach_hang','nhan_vien','quan_tri_vien') NOT NULL DEFAULT 'khach_hang',
    TrangThai  TINYINT(1)   NOT NULL DEFAULT 1,    -- 1: hoạt động, 0: bị khóa
    NgayTao    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE KhachHang (
    MaKhachHang INT PRIMARY KEY,                   -- cùng giá trị với TaiKhoan.MaTaiKhoan (1-1)
    HoTen       VARCHAR(100) NOT NULL,
    CONSTRAINT fk_khachhang_taikhoan FOREIGN KEY (MaKhachHang)
        REFERENCES TaiKhoan (MaTaiKhoan) ON DELETE CASCADE
);

CREATE TABLE TheLoai (
    MaTheLoai  INT AUTO_INCREMENT PRIMARY KEY,
    TenTheLoai VARCHAR(100) NOT NULL
);

CREATE TABLE Sach (
    MaSach     INT AUTO_INCREMENT PRIMARY KEY,
    TenSach    VARCHAR(200) NOT NULL,
    TacGia     VARCHAR(150) NOT NULL,
    GiaBan     INT UNSIGNED NOT NULL,
    GiaGoc     INT UNSIGNED NULL,                  -- NULL: không giảm giá
    DanhGia    TINYINT UNSIGNED NOT NULL DEFAULT 0,-- 0-5 sao
    AnhBia     VARCHAR(255) NULL,                  -- tên file trong public/assets/images/books/
    LuotXem    INT UNSIGNED NOT NULL DEFAULT 0,
    DaBan      INT UNSIGNED NOT NULL DEFAULT 0,
    NgayThem   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    TrangThai  TINYINT(1) NOT NULL DEFAULT 1,      -- 1: đang bán, 0: ẩn
    MaTheLoai  INT NULL,
    CONSTRAINT fk_sach_theloai FOREIGN KEY (MaTheLoai) REFERENCES TheLoai (MaTheLoai)
);
