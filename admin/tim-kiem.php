<?php
// Tìm kiếm nội bộ dành cho Quản trị viên: Sách, Tài khoản, Đơn hàng, Khuyến mãi.
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);

$q    = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$loai = is_string($_GET['loai'] ?? null) ? $_GET['loai'] : 'tat_ca';
$loaiMap = [
    'tat_ca'     => 'Tất cả',
    'sach'       => 'Sách',
    'tai_khoan'  => 'Tài khoản',
    'don_hang'   => 'Đơn hàng',
    'khuyen_mai' => 'Khuyến mãi',
];
if (!isset($loaiMap[$loai])) {
    $loai = 'tat_ca';
}

$kqSach = [];
$kqTK   = [];
$kqDon  = [];
$kqKM   = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $qId  = ltrim($q, '#');

    if ($loai === 'tat_ca' || $loai === 'sach') {
        $st = $conn->prepare(
            "SELECT s.MaSach, s.TenSach, s.TacGia, s.ISBN, s.GiaBan, s.SoLuongTon,
                    s.TrangThai, s.TrangThaiDuyet, d.TenDanhMuc
               FROM Sach s
               JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
              WHERE s.TenSach LIKE ? OR s.TacGia LIKE ? OR s.ISBN LIKE ? OR CAST(s.MaSach AS CHAR) = ?
              ORDER BY s.NgayTao DESC
              LIMIT 40"
        );
        $st->bind_param("ssss", $like, $like, $like, $qId);
        $st->execute();
        $kqSach = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
    }

    if ($loai === 'tat_ca' || $loai === 'tai_khoan') {
        $st = $conn->prepare(
            "SELECT t.MaTaiKhoan, t.TenDangNhap, t.Email, t.VaiTro, t.TrangThai,
                    COALESCE(k.HoTen, n.HoTen, '') AS HoTen
               FROM TaiKhoan t
               LEFT JOIN KhachHang k ON k.MaKhachHang = t.MaTaiKhoan
               LEFT JOIN NhanVien  n ON n.MaNhanVien  = t.MaTaiKhoan
              WHERE CAST(t.MaTaiKhoan AS CHAR) = ?
                 OR t.TenDangNhap LIKE ?
                 OR t.Email LIKE ?
                 OR k.HoTen LIKE ?
                 OR n.HoTen LIKE ?
              ORDER BY t.NgayTao DESC
              LIMIT 40"
        );
        $st->bind_param("sssss", $qId, $like, $like, $like, $like);
        $st->execute();
        $kqTK = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
    }

    if ($loai === 'tat_ca' || $loai === 'don_hang') {
        $st = $conn->prepare(
            "SELECT d.MaDonHang, d.NgayDat, d.TrangThai, d.TrangThaiThanhToan,
                    d.TenNguoiNhan, d.SoDienThoaiNhan, d.TongThanhToan, k.HoTen
               FROM DonHang d
               JOIN KhachHang k ON k.MaKhachHang = d.MaKhachHang
              WHERE CAST(d.MaDonHang AS CHAR) = ?
                 OR d.TenNguoiNhan LIKE ?
                 OR d.SoDienThoaiNhan LIKE ?
                 OR k.HoTen LIKE ?
              ORDER BY d.NgayDat DESC
              LIMIT 40"
        );
        $st->bind_param("ssss", $qId, $like, $like, $like);
        $st->execute();
        $kqDon = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
    }

    if ($loai === 'tat_ca' || $loai === 'khuyen_mai') {
        $st = $conn->prepare(
            "SELECT k.MaKhuyenMai, k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.TrangThai,
                    k.NgayBatDau, k.NgayKetThuc, d.TenDanhMuc
               FROM KhuyenMai k
               LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
              WHERE k.MaCode LIKE ? OR d.TenDanhMuc LIKE ?
              ORDER BY k.NgayBatDau DESC
              LIMIT 40"
        );
        $st->bind_param("ss", $like, $like);
        $st->execute();
        $kqKM = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
    }
}

$tieuDe = 'Tìm kiếm nội bộ';
include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1 class="tk-title">Tìm kiếm nội bộ</h1>
        <p class="tk-sub">Tra cứu nhanh sách, tài khoản, đơn hàng và mã khuyến mãi trong hệ thống</p>

        <section class="ad-panel">
            <form method="get" class="ad-form">
                <label>Phạm vi
                    <select name="loai">
                        <?php foreach ($loaiMap as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"<?= $loai === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label style="flex:1;min-width:240px">Từ khóa
                    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Tên sách, ISBN, mã đơn, email, tên tài khoản, mã giảm giá...">
                </label>
                <button class="ad-btn" type="submit" style="padding:9px 20px">Tìm kiếm</button>
            </form>
        </section>

        <?php if ($q === ''): ?>
            <section class="ad-panel"><p class="ad-empty">Nhập từ khóa ở ô trên hoặc thanh tìm kiếm trên header để tra cứu nội bộ.</p></section>
        <?php elseif (!$kqSach && !$kqTK && !$kqDon && !$kqKM): ?>
            <section class="ad-panel"><p class="ad-empty">Không tìm thấy kết quả nội bộ phù hợp với "<?= e($q) ?>".</p></section>
        <?php endif; ?>

        <?php if ($kqSach): ?>
            <section class="ad-panel">
                <h2>Sách (<?= count($kqSach) ?>)</h2>
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <tr><th>Mã</th><th>Tên sách</th><th>Tác giả / ISBN</th><th>Danh mục</th><th>Giá bán</th><th>Tồn</th><th>Duyệt</th><th></th></tr>
                        <?php foreach ($kqSach as $s): ?>
                            <tr>
                                <td>#<?= (int)$s['MaSach'] ?></td>
                                <td><strong><?= e($s['TenSach']) ?></strong></td>
                                <td><?= e($s['TacGia']) ?><br><small class="ad-note"><?= e($s['ISBN'] ?: '—') ?></small></td>
                                <td><?= e($s['TenDanhMuc']) ?></td>
                                <td><?= e(dinhDangTien($s['GiaBan'])) ?></td>
                                <td><?= (int)$s['SoLuongTon'] ?></td>
                                <td><span class="ad-tag <?= $s['TrangThaiDuyet'] === 'da duyet' ? 'ok' : ($s['TrangThaiDuyet'] === 'bi tu choi' ? 'xau' : 'cho') ?>"><?= e($s['TrangThaiDuyet']) ?></span></td>
                                <td><a class="ad-btn" href="chi-tiet-sach.php?id=<?= (int)$s['MaSach'] ?>">Chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($kqTK): ?>
            <section class="ad-panel">
                <h2>Tài khoản (<?= count($kqTK) ?>)</h2>
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <tr><th>ID</th><th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Vai trò</th><th>Trạng thái</th><th></th></tr>
                        <?php foreach ($kqTK as $t): $khoa = $t['TrangThai'] === 'bi khoa'; ?>
                            <tr>
                                <td>#<?= (int)$t['MaTaiKhoan'] ?></td>
                                <td><strong><?= e($t['TenDangNhap']) ?></strong></td>
                                <td><?= e($t['HoTen'] ?: '—') ?></td>
                                <td><?= e($t['Email']) ?></td>
                                <td><?= e($t['VaiTro']) ?></td>
                                <td><span class="ad-tag <?= $khoa ? 'xau' : 'ok' ?>"><?= $khoa ? 'Bị khóa' : 'Hoạt động' ?></span></td>
                                <td><a class="ad-btn" href="quan-ly-tai-khoan.php?q=<?= urlencode($t['TenDangNhap']) ?>">Quản lý</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($kqDon): ?>
            <section class="ad-panel">
                <h2>Đơn hàng (<?= count($kqDon) ?>)</h2>
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <tr><th>Mã đơn</th><th>Khách hàng</th><th>Người nhận / SĐT</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thanh toán</th></tr>
                        <?php foreach ($kqDon as $d): ?>
                            <tr>
                                <td><strong>#<?= (int)$d['MaDonHang'] ?></strong></td>
                                <td><?= e($d['HoTen']) ?></td>
                                <td><?= e($d['TenNguoiNhan']) ?><br><small class="ad-note"><?= e($d['SoDienThoaiNhan']) ?></small></td>
                                <td><?= e(date('d/m/Y H:i', strtotime($d['NgayDat']))) ?></td>
                                <td><strong><?= e(dinhDangTien($d['TongThanhToan'])) ?></strong></td>
                                <td><span class="ad-tag"><?= e($d['TrangThai']) ?></span></td>
                                <td><span class="ad-tag"><?= e($d['TrangThaiThanhToan']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($kqKM): ?>
            <section class="ad-panel">
                <h2>Mã khuyến mãi (<?= count($kqKM) ?>)</h2>
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <tr><th>Mã</th><th>Giảm</th><th>Áp dụng</th><th>Thời gian</th><th>Trạng thái</th><th></th></tr>
                        <?php foreach ($kqKM as $k): ?>
                            <tr>
                                <td><strong><?= e($k['MaCode']) ?></strong></td>
                                <td><?= $k['LoaiGiam'] === 'phan tram'
                                    ? e(rtrim(rtrim(number_format((float)$k['GiaTriGiam'], 2, ',', '.'), '0'), ',')) . '%'
                                    : e(dinhDangTien($k['GiaTriGiam'])) ?></td>
                                <td><?= e($k['TenDanhMuc'] ?? 'Tất cả') ?></td>
                                <td><?= e(date('d/m/Y', strtotime($k['NgayBatDau']))) ?> → <?= e(date('d/m/Y', strtotime($k['NgayKetThuc']))) ?></td>
                                <td><span class="ad-tag"><?= e($k['TrangThai']) ?></span></td>
                                <td><a class="ad-btn" href="quan-ly-khuyen-mai.php">Xem</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>
</div>
<?php include("../layout/footer.php"); ?>
