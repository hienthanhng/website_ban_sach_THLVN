<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Auth;
use App\Core\Model;

/** Lớp thực thể TaiKhoan (thông tin đăng nhập). Họ tên khách hàng nằm ở bảng KhachHang. */
final class TaiKhoan extends Model
{
    public function timTheoEmail(string $email): ?array
    {
        return $this->fetchOne(
            'SELECT tk.MaTaiKhoan, tk.Email, tk.MatKhau, tk.VaiTro, tk.TrangThai, kh.HoTen
             FROM TaiKhoan tk
             LEFT JOIN KhachHang kh ON kh.MaKhachHang = tk.MaTaiKhoan
             WHERE tk.Email = :email
             LIMIT 1',
            [':email' => $email]
        );
    }

    /** Tạo tài khoản + hồ sơ khách hàng trong cùng một giao dịch. Trả về MaTaiKhoan mới. */
    public function taoKhachHang(string $hoTen, string $email, string $matKhau): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO TaiKhoan (Email, MatKhau, VaiTro) VALUES (:email, :mk, :vt)'
            );
            $stmt->execute([
                ':email' => $email,
                ':mk'    => password_hash($matKhau, PASSWORD_DEFAULT),
                ':vt'    => Auth::KHACH_HANG,
            ]);
            $id = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare('INSERT INTO KhachHang (MaKhachHang, HoTen) VALUES (:id, :ten)');
            $stmt->execute([':id' => $id, ':ten' => $hoTen]);

            $this->db->commit();
            return $id;
        } catch (\Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
    }
}
