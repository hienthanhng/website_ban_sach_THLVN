<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Lớp thực thể Sach (bảng Sach). */
final class Sach extends Model
{
    /** Các tab ở trang chủ: khóa dùng trên URL (?tab=...), nhãn hiển thị, cách sắp xếp. */
    public const TABS = [
        'pho-bien' => ['label' => 'Phổ biến', 'order' => 'LuotXem DESC'],
        'ban-chay' => ['label' => 'Bán chạy', 'order' => 'DaBan DESC'],
        'hang-moi' => ['label' => 'Hàng mới', 'order' => 'NgayThem DESC'],
    ];

    /** Lấy sách theo tab, có phân trang. */
    public function layTheoTab(string $tab, int $page, int $perPage): array
    {
        // $order lấy từ danh sách cố định ở trên (không lấy từ người dùng) nên an toàn khi nối chuỗi
        $order = (self::TABS[$tab] ?? self::TABS['pho-bien'])['order'];

        $sql = "SELECT MaSach, TenSach, TacGia, GiaBan, GiaGoc, DanhGia, AnhBia
                FROM Sach
                WHERE TrangThai = 1
                ORDER BY {$order}, MaSach DESC
                LIMIT :limit OFFSET :offset";

        return $this->fetchAll($sql, [
            ':limit'  => $perPage,
            ':offset' => ($page - 1) * $perPage,
        ]);
    }

    /** Tổng số sách đang bán. */
    public function demDangBan(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS n FROM Sach WHERE TrangThai = 1');
        return (int) ($row['n'] ?? 0);
    }
}
