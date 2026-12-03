<?php
/* ============================================================
   TRANG CHỦ NHÂN VIÊN - dữ liệu lấy từ CSDL (website_ban_sach)
   Chỉ tài khoản có VaiTro = 'nhan vien' mới vào được.
   ============================================================ */
require_once __DIR__ . "/../both/auth_check.php";   // nạp db.php + checkSession/requireRole
require_once __DIR__ . "/../functions.php";         // e(), dinhDangTien()
requireRole(ROLE_STAFF);

// Sách có tồn kho <= ngưỡng này thì bị coi là "sắp hết" (0 = "hết hàng")
const NGUONG_SAP_HET = 5;
// Số dòng tối đa hiển thị trong mỗi danh sách trên trang chủ
const SO_DONG_DS = 5;

/** Lấy một giá trị đếm (COUNT) từ một câu SQL không có tham số. */
function demSo(mysqli $conn, string $sql): int
{
    $rs = $conn->query($sql);
    return $rs ? (int) $rs->fetch_row()[0] : 0;
}

/** "Nguyễn Văn An" -> "VA" (hai chữ cái đầu của hai từ cuối) */
function layChuCai(string $ten): string
{
    $tu = preg_split('/\s+/u', trim($ten), -1, PREG_SPLIT_NO_EMPTY);
    if (!$tu) return 'NV';
    $cuoi = array_slice($tu, -2);
    $s = '';
    foreach ($cuoi as $t) $s .= mb_strtoupper(mb_substr($t, 0, 1, 'UTF-8'), 'UTF-8');
    return $s;
}

/** Cắt chuỗi dài cho gọn khi hiển thị */
function cat(string $s, int $n = 60): string
{
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    return mb_strlen($s, 'UTF-8') > $n ? mb_substr($s, 0, $n - 1, 'UTF-8') . '…' : $s;
}

$maNV = (int) $_SESSION['user_id'];   // NhanVien.MaNhanVien trùng với TaiKhoan.MaTaiKhoan

// ---- 1. Thông tin nhân viên đang đăng nhập ----
$tenNV = $_SESSION['fullname'] ?? ($_SESSION['username'] ?? 'Nhân viên');
$stmt = $conn->prepare("SELECT HoTen FROM NhanVien WHERE MaNhanVien = ?");
$stmt->bind_param("i", $maNV);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) {
    $tenNV = $row['HoTen'];
}
$stmt->close();
$nhanVien = ['ten' => $tenNV, 'vaiTro' => 'Nhân viên', 'chuCai' => layChuCai($tenNV)];

// ---- 2. Menu bên trái ----
$menu = [
    'Quản lý sách'          => ['Thêm sách mới', 'Sửa thông tin sách', 'Ẩn sách', 'Tìm sách nội bộ'],
    'Quản lý kho'           => ['Xem tồn kho', 'Lập phiếu nhập', 'Lập phiếu xuất', 'Lập phiếu kiểm kê'],
    'Quản lý đơn hàng'      => ['Xác nhận đơn hàng', 'Cập nhật trạng thái đơn hàng', 'Xem đơn hàng đã xác nhận'],
    'Chăm sóc khách hàng'   => ['Tra cứu khách hàng', 'Khóa tài khoản khách hàng', 'Xử lý đổi trả', 'Hỗ trợ và tư vấn'],
];

// ---- 3. Bốn thẻ thống kê ----
$soDonCho   = demSo($conn, "SELECT COUNT(*) FROM DonHang WHERE TrangThai = 'cho xac nhan'");
$soSachHet  = demSo($conn, "SELECT COUNT(*) FROM Sach
                            WHERE TrangThai = 'dang ban' AND SoLuongTon <= " . NGUONG_SAP_HET);
$soDoiTra   = demSo($conn, "SELECT COUNT(*) FROM YeuCauDoiTra WHERE TrangThai = 'cho duyet'");
$soHoTro    = demSo($conn, "SELECT COUNT(*) FROM YeuCauHoTro WHERE TrangThai IN ('moi', 'dang xu ly')");

// Chưa có trang đích thì để '#', làm xong trang nào thì sửa link ở đây
$thongKe = [
    ['so' => $soDonCho,  'nhan' => 'Đơn chờ xác nhận',        'mau' => 'xanh', 'link' => 'Xem danh sách →',     'href' => BASE_URL . 'staff/don-hang.php'],
    ['so' => $soSachHet, 'nhan' => 'Sách sắp hết / hết hàng', 'mau' => 'cam',  'link' => 'Xem tồn kho →',       'href' => '#'],
    ['so' => $soDoiTra,  'nhan' => 'Đổi trả chờ xử lý',       'mau' => 'do',   'link' => 'Xử lý đổi trả →',     'href' => '#'],
    ['so' => $soHoTro,   'nhan' => 'Hỗ trợ chưa phản hồi',    'mau' => 'luc',  'link' => 'Hỗ trợ và tư vấn →',  'href' => '#'],
];
$tongViec = $soDonCho + $soDoiTra + $soHoTro;   // việc phải xử lý (không tính cảnh báo kho)

// ---- 4. Đơn hàng chờ xác nhận (mới nhất trước) ----
$donChoXuLy = [];
$rs = $conn->query("SELECT d.MaDonHang, k.HoTen, d.NgayDat, d.TongThanhToan
                    FROM DonHang d
                    JOIN KhachHang k ON k.MaKhachHang = d.MaKhachHang
                    WHERE d.TrangThai = 'cho xac nhan'
                    ORDER BY d.NgayDat DESC
                    LIMIT " . SO_DONG_DS);
while ($r = $rs->fetch_assoc()) {
    $donChoXuLy[] = [
        'id'    => (int) $r['MaDonHang'],
        'ma'    => '#DH' . $r['MaDonHang'],
        'khach' => $r['HoTen'],
        'ngay'  => date('d/m/Y', strtotime($r['NgayDat'])),
        'tien'  => $r['TongThanhToan'],
    ];
}

// ---- 5. Cảnh báo tồn kho (ít nhất lên trước) ----
$canhBaoKho = [];
$rs = $conn->query("SELECT TenSach, SoLuongTon FROM Sach
                    WHERE TrangThai = 'dang ban' AND SoLuongTon <= " . NGUONG_SAP_HET . "
                    ORDER BY SoLuongTon ASC, TenSach ASC
                    LIMIT " . SO_DONG_DS);
while ($r = $rs->fetch_assoc()) {
    $canhBaoKho[] = ['ten' => $r['TenSach'], 'sl' => (int) $r['SoLuongTon']];
}

// ---- 6. Yêu cầu mới: đổi trả đang chờ duyệt + hỗ trợ chưa phản hồi, mới nhất trước ----
$yeuCauMoi = [];
$rs = $conn->query("
    (SELECT 'Đổi trả' AS loai, CONCAT('Đổi trả – #DH', y.MaDonHang) AS tieuDe,
            y.LyDo AS moTa, y.NgayTao AS ngayTao
       FROM YeuCauDoiTra y
      WHERE y.TrangThai = 'cho duyet')
    UNION ALL
    (SELECT 'Hỗ trợ' AS loai, CONCAT('Hỗ trợ – ', k.HoTen) AS tieuDe,
            h.TieuDe AS moTa, h.NgayTao AS ngayTao
       FROM YeuCauHoTro h
       JOIN KhachHang k ON k.MaKhachHang = h.MaKhachHang
      WHERE h.TrangThai IN ('moi', 'dang xu ly'))
    ORDER BY ngayTao DESC
    LIMIT " . SO_DONG_DS);
while ($r = $rs->fetch_assoc()) {
    $yeuCauMoi[] = ['loai' => $r['loai'], 'tieuDe' => $r['tieuDe'], 'moTa' => cat($r['moTa'])];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang chủ nhân viên - Nhà sách trực tuyến</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Noto+Serif:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>staff/staff.css">
</head>
<body>
<div class="app">

    <!-- ========== ĐẦU TRANG ========== -->
    <header>
        <a class="logo" href="#"><b>NHÓM 4</b><small>Nhà sách trực tuyến</small></a>

        <form class="search" action="#" method="get">
            <select name="loai">
                <option>Tất cả</option><option>Sách</option><option>Đơn hàng</option><option>Khách hàng</option>
            </select>
            <input type="text" name="q" placeholder="Tìm sách theo tên, tác giả hoặc mã sách...">
            <button type="submit">Tìm</button>
        </form>

        <div class="actions">
            <button class="bell" title="Thông báo">🔔<?php if ($tongViec > 0): ?><em><?= (int) $tongViec ?></em><?php endif; ?></button>
            <div class="user">
                <span class="avatar"><?= e($nhanVien['chuCai']) ?></span>
                <div><b><?= e($nhanVien['ten']) ?></b><small><?= e($nhanVien['vaiTro']) ?></small></div>
            </div>
            <a class="btn" href="<?= BASE_URL ?>both/logout.php">Đăng xuất</a>
        </div>
    </header>

    <!-- ========== MENU BÊN TRÁI ========== -->
    <aside>
        <nav>
            <a class="active" href="#">Trang chủ</a>
            <?php foreach ($menu as $nhom => $chucNang): ?>
                <details>
                    <summary><?= e($nhom) ?></summary>
                    <div class="sub">
                        <?php foreach ($chucNang as $ten): ?>
                            <a href="#"><?= e($ten) ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- ========== NỘI DUNG ========== -->
    <main>
        <section class="banner">
            <div>
                <h1>Xin chào, <?= e($nhanVien['ten']) ?></h1>
                <p>Hôm nay bạn có <?= $tongViec ?> việc cần xử lý.</p>
                <a class="btn" href="<?= BASE_URL ?>staff/don-hang.php">Xem đơn chờ xác nhận</a>
            </div>
            <div class="date"><small>Hôm nay</small><b><?= date('d/m/Y') ?></b></div>
        </section>

        <section class="stats">
            <?php foreach ($thongKe as $t): ?>
                <div class="stat <?= e($t['mau']) ?>">
                    <strong><?= (int)$t['so'] ?></strong>
                    <span><?= e($t['nhan']) ?></span>
                    <a href="<?= e($t['href']) ?>"><?= e($t['link']) ?></a>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="card">
            <h2>Thao tác nhanh</h2>
            <div class="pills">
                <a class="pill fill" href="#">+ Thêm sách mới</a>
                <a class="pill" href="#">Lập phiếu nhập</a>
                <a class="pill" href="#">Lập phiếu xuất</a>
                <a class="pill" href="#">Lập phiếu kiểm kê</a>
            </div>
        </section>

        <section class="cols">
            <!-- Bảng đơn hàng -->
            <div class="card">
                <div class="head"><h2>Đơn hàng chờ xử lý</h2><a href="<?= BASE_URL ?>staff/don-hang.php">Xem tất cả</a></div>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php if (!$donChoXuLy): ?>
                            <tr><td colspan="6" style="text-align:center;color:#6B7280">Không có đơn hàng nào đang chờ xác nhận.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($donChoXuLy as $dh): ?>
                            <tr>
                                <td><?= e($dh['ma']) ?></td>
                                <td><?= e($dh['khach']) ?></td>
                                <td><?= e($dh['ngay']) ?></td>
                                <td class="money"><?= dinhDangTien($dh['tien']) ?></td>
                                <td><span class="badge warn">Chờ xử lý</span></td>
                                <td><a href="#">Xem chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Cột phải -->
            <div class="col">
                <div class="card">
                    <div class="head"><h2>Cảnh báo tồn kho</h2><a href="#">Xem tồn kho</a></div>
                    <ul class="list">
                        <?php if (!$canhBaoKho): ?><li><small>Tồn kho ổn định, chưa có sách nào sắp hết.</small></li><?php endif; ?>
                        <?php foreach ($canhBaoKho as $s): ?>
                            <li>
                                <div><b><?= e($s['ten']) ?></b><small>Còn lại: <?= (int)$s['sl'] ?></small></div>
                                <?php if ($s['sl'] == 0): ?>
                                    <span class="badge danger">Hết hàng</span>
                                <?php else: ?>
                                    <span class="badge warn">Sắp hết</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="card">
                    <div class="head"><h2>Yêu cầu mới cần xử lý</h2><a href="#">Xem tất cả</a></div>
                    <ul class="list">
                        <?php if (!$yeuCauMoi): ?><li><small>Không có yêu cầu nào cần xử lý.</small></li><?php endif; ?>
                        <?php foreach ($yeuCauMoi as $y): ?>
                            <li>
                                <div><b><?= e($y['tieuDe']) ?></b><small><?= e($y['moTa']) ?></small></div>
                                <span class="badge <?= $y['loai'] === 'Đổi trả' ? 'danger' : 'ok' ?>"><?= e($y['loai']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </section>

        <footer>© 2026 Nhà sách trực tuyến – Nhóm 4</footer>
    </main>
</div>
</body>
</html>