<?php
// API JSON cho khung chat hỗ trợ & tư vấn phía Nhân viên (bảng YeuCauHoTro).
require_once __DIR__ . '/inc/du-lieu.php';

header('Content-Type: application/json; charset=utf-8');

$layDanhSachKhachChat = function () use ($conn): array {
    $sql = "SELECT k.MaKhachHang, k.HoTen, k.SoDienThoai, t.Email,
                   COUNT(y.MaYeuCauHoTro) AS TongTin,
                   SUM(CASE WHEN y.TrangThai IN ('moi', 'dang xu ly') THEN 1 ELSE 0 END) AS SoCho,
                   MAX(y.NgayTao) AS LanCuoi,
                   (SELECT y2.NoiDung FROM YeuCauHoTro y2
                     WHERE y2.MaKhachHang = k.MaKhachHang
                     ORDER BY y2.NgayTao DESC, y2.MaYeuCauHoTro DESC LIMIT 1) AS TinCuoi,
                   (SELECT y3.PhanHoi FROM YeuCauHoTro y3
                     WHERE y3.MaKhachHang = k.MaKhachHang
                     ORDER BY y3.NgayTao DESC, y3.MaYeuCauHoTro DESC LIMIT 1) AS PhanHoiCuoi
              FROM KhachHang k
              JOIN TaiKhoan t ON t.MaTaiKhoan = k.MaKhachHang
              JOIN YeuCauHoTro y ON y.MaKhachHang = k.MaKhachHang
             GROUP BY k.MaKhachHang, k.HoTen, k.SoDienThoai, t.Email
             ORDER BY (SUM(CASE WHEN y.TrangThai IN ('moi', 'dang xu ly') THEN 1 ELSE 0 END) > 0) DESC,
                      MAX(GREATEST(y.NgayTao, IFNULL(y.NgayPhanHoi, y.NgayTao))) DESC,
                      k.MaKhachHang ASC";
    $rows = truyVan($conn, $sql);
    return array_map(function ($r) {
        return [
            'maKhach'    => (int)$r['MaKhachHang'],
            'hoTen'      => $r['HoTen'],
            'chuCai'     => chuCaiDau($r['HoTen']),
            'sdt'        => (string)($r['SoDienThoai'] ?? ''),
            'email'      => (string)($r['Email'] ?? ''),
            'soCho'      => (int)$r['SoCho'],
            'tongTin'    => (int)$r['TongTin'],
            'lanCuoi'    => (string)$r['LanCuoi'],
            'tinCuoi'    => trim((string)$r['TinCuoi']) !== '' ? (string)$r['TinCuoi'] : (string)$r['PhanHoiCuoi'],
        ];
    }, $rows);
};

$layHoiThoai = function (int $maKH) use ($conn): array {
    if ($maKH <= 0) {
        return [];
    }
    return truyVan(
        $conn,
        "SELECT y.MaYeuCauHoTro, y.TieuDe, y.NoiDung, y.NgayTao, y.TrangThai,
                y.PhanHoi, y.NgayPhanHoi, y.MaSach,
                n.HoTen AS TenNhanVien, s.TenSach
           FROM YeuCauHoTro y
           LEFT JOIN NhanVien n ON n.MaNhanVien = y.MaNhanVien
           LEFT JOIN Sach s     ON s.MaSach     = y.MaSach
          WHERE y.MaKhachHang = ?
          ORDER BY y.NgayTao ASC, y.MaYeuCauHoTro ASC",
        'i',
        [$maKH]
    );
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maKH     = max(0, (int)($_POST['ma_khach_hang'] ?? 0));
    $hanhDong = layPost('hanhDong');
    $noiDung  = layPost('noiDung');
    $chon     = (isset($_POST['sach']) && is_array($_POST['sach']))
        ? array_values(array_filter($_POST['sach'], 'is_string'))
        : [];

    if ($maKH <= 0 || !truyVan($conn, "SELECT 1 FROM KhachHang WHERE MaKhachHang = ? LIMIT 1", 'i', [$maKH])) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'loi' => 'Không tìm thấy khách hàng cần phản hồi.'], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($hanhDong === 'ghinho') {
        thucThi(
            $conn,
            "UPDATE YeuCauHoTro SET TrangThai = 'dang xu ly', MaNhanVien = ?
              WHERE MaKhachHang = ? AND TrangThai IN ('moi', 'dang xu ly')",
            'ii',
            [$nhanVien['ma'], $maKH]
        );
        echo json_encode([
            'ok'        => true,
            'thongBao'  => 'Đã đánh dấu đang tìm sách phù hợp cho khách hàng.',
            'customers' => $layDanhSachKhachChat(),
            'messages'  => $layHoiThoai($maKH),
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if ($hanhDong === 'gui') {
        $dsSach = [];
        foreach ($chon as $m) {
            $sc = timTheoMa($sachs, $m);
            if ($sc) {
                $dsSach[] = $sc;
            }
        }

        if ($noiDung === '' && !$dsSach) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'loi' => 'Vui lòng nhập nội dung phản hồi hoặc chọn sách đề xuất.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        if (mb_strlen($noiDung) > 1500) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'loi' => 'Nội dung phản hồi tối đa 1500 ký tự.'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $phanHoi = $noiDung !== '' ? $noiDung : 'Mời bạn tham khảo các đầu sách phù hợp dưới đây:';
        if ($dsSach) {
            $phanHoi .= "\n\nSách đề xuất:";
            foreach ($dsSach as $s) {
                $phanHoi .= "\n- " . $s['ten'] . ' – ' . $s['tacGia'];
            }
        }
        $maSachChinh = $dsSach ? (int)$dsSach[0]['ma'] : null;

        $loiGhi = trongGiaoDich($conn, function () use ($conn, $maKH, $nhanVien, $phanHoi, $maSachChinh) {
            $cho = truyVan(
                $conn,
                "SELECT MaYeuCauHoTro FROM YeuCauHoTro
                  WHERE MaKhachHang = ? AND TrangThai IN ('moi', 'dang xu ly')
                  ORDER BY NgayTao ASC, MaYeuCauHoTro ASC FOR UPDATE",
                'i',
                [$maKH]
            );

            if ($cho) {
                $cuoi = end($cho);
                $maCuoi = (int)$cuoi['MaYeuCauHoTro'];

                // Các tin nhắn liên tiếp trước đó trong cùng lượt hỏi đánh dấu đã gộp phản hồi
                if (count($cho) > 1) {
                    $idsTruoc = array_slice(array_column($cho, 'MaYeuCauHoTro'), 0, -1);
                    $in = implode(',', array_fill(0, count($idsTruoc), '?'));
                    $stPrev = $conn->prepare(
                        "UPDATE YeuCauHoTro
                            SET TrangThai = 'da phan hoi', MaNhanVien = ?, NgayPhanHoi = NOW()
                          WHERE MaYeuCauHoTro IN ($in)"
                    );
                    $stPrev->bind_param('i' . str_repeat('i', count($idsTruoc)), $nhanVien['ma'], ...$idsTruoc);
                    $stPrev->execute();
                    $stPrev->close();
                }

                thucThi(
                    $conn,
                    "UPDATE YeuCauHoTro
                        SET PhanHoi = ?, NgayPhanHoi = NOW(), TrangThai = 'da phan hoi', MaNhanVien = ?, MaSach = ?
                      WHERE MaYeuCauHoTro = ?",
                    'siii',
                    [$phanHoi, $nhanVien['ma'], $maSachChinh, $maCuoi]
                );
            } else {
                // Nhân viên gửi tin nhắn bổ sung sau khi đã phản hồi các tin trước
                thucThi(
                    $conn,
                    "INSERT INTO YeuCauHoTro (TieuDe, NoiDung, TrangThai, PhanHoi, NgayPhanHoi, MaKhachHang, MaNhanVien, MaSach)
                     VALUES ('Tin nhắn từ nhân viên', '', 'da phan hoi', ?, NOW(), ?, ?, ?)",
                    'siii',
                    [$phanHoi, $maKH, $nhanVien['ma'], $maSachChinh]
                );
            }
            return null;
        });

        if ($loiGhi !== null) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'loi' => $loiGhi], JSON_UNESCAPED_UNICODE);
            exit();
        }

        echo json_encode([
            'ok'        => true,
            'thongBao'  => 'Đã gửi phản hồi tới khách hàng.',
            'customers' => $layDanhSachKhachChat(),
            'messages'  => $layHoiThoai($maKH),
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'loi' => 'Hành động không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$maKH = max(0, (int)($_GET['kh'] ?? 0));
$customers = $layDanhSachKhachChat();
if ($maKH === 0 && $customers) {
    $maKH = (int)$customers[0]['maKhach'];
}

echo json_encode([
    'ok'        => true,
    'activeKh'  => $maKH,
    'customers' => $customers,
    'messages'  => $layHoiThoai($maKH),
], JSON_UNESCAPED_UNICODE);
