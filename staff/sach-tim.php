<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Tìm kiếm nội bộ';
$moTa   = 'Tra cứu nhanh sách, đơn hàng và khách hàng trong hệ thống.';

$q    = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$loai = is_string($_GET['loai'] ?? null) ? $_GET['loai'] : 'tat_ca';
$loaiMap = [
    'tat_ca'     => 'Tất cả',
    'sach'       => 'Sách',
    'don_hang'   => 'Đơn hàng',
    'khach_hang' => 'Khách hàng',
];
// Tương thích nếu chọn tên tiếng Việt từ phiên bản cũ
$mapCu = ['Tất cả' => 'tat_ca', 'Sách' => 'sach', 'Đơn hàng' => 'don_hang', 'Khách hàng' => 'khach_hang'];
if (isset($mapCu[$loai])) {
    $loai = $mapCu[$loai];
}
if (!isset($loaiMap[$loai])) {
    $loai = 'tat_ca';
}

$ma       = trim(is_string($_GET['ma'] ?? null) ? $_GET['ma'] : '');
$chiTiet  = $ma !== '' ? layThongTinSach($conn, $ma) : null;

$kqSach  = [];
$kqDon   = [];
$kqKhach = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $qId  = ltrim($q, '#');

    if ($loai === 'tat_ca' || $loai === 'sach') {
        $stS = $conn->prepare(
            "SELECT s.MaSach, s.TenSach, s.TacGia, s.ISBN, s.GiaBan, s.SoLuongTon,
                    s.TrangThai, s.TrangThaiDuyet, d.TenDanhMuc
               FROM Sach s
               JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
              WHERE s.TenSach LIKE ? OR s.TacGia LIKE ? OR s.ISBN LIKE ? OR CAST(s.MaSach AS CHAR) = ?
              ORDER BY s.MaSach DESC
              LIMIT 50"
        );
        $stS->bind_param("ssss", $like, $like, $like, $qId);
        $stS->execute();
        $kqSach = $stS->get_result()->fetch_all(MYSQLI_ASSOC);
        $stS->close();
    }

    if ($loai === 'tat_ca' || $loai === 'don_hang') {
        $stD = $conn->prepare(
            "SELECT d.MaDonHang, d.NgayDat, d.TrangThai, d.TongThanhToan, d.TenNguoiNhan,
                    d.SoDienThoaiNhan, k.HoTen
               FROM DonHang d
               JOIN KhachHang k ON k.MaKhachHang = d.MaKhachHang
              WHERE CAST(d.MaDonHang AS CHAR) = ?
                 OR d.TenNguoiNhan LIKE ?
                 OR d.SoDienThoaiNhan LIKE ?
                 OR k.HoTen LIKE ?
              ORDER BY d.NgayDat DESC, d.MaDonHang DESC
              LIMIT 50"
        );
        $stD->bind_param("ssss", $qId, $like, $like, $like);
        $stD->execute();
        $kqDon = $stD->get_result()->fetch_all(MYSQLI_ASSOC);
        $stD->close();
    }

    if ($loai === 'tat_ca' || $loai === 'khach_hang') {
        $stK = $conn->prepare(
            "SELECT k.MaKhachHang, k.HoTen, k.SoDienThoai, t.TenDangNhap, t.Email, t.TrangThai
               FROM KhachHang k
               JOIN TaiKhoan t ON t.MaTaiKhoan = k.MaKhachHang
              WHERE CAST(k.MaKhachHang AS CHAR) = ?
                 OR k.HoTen LIKE ?
                 OR k.SoDienThoai LIKE ?
                 OR t.Email LIKE ?
                 OR t.TenDangNhap LIKE ?
              ORDER BY k.MaKhachHang DESC
              LIMIT 50"
        );
        $stK->bind_param("sssss", $qId, $like, $like, $like, $like);
        $stK->execute();
        $kqKhach = $stK->get_result()->fetch_all(MYSQLI_ASSOC);
        $stK->close();
    }
}

$nhanDon = [
    'cho xac nhan' => ['Chờ xác nhận', 'warn', 'donhang-xac-nhan.php?ma='],
    'da xac nhan'  => ['Đã xác nhận',  'ok',   'donhang-da-xac-nhan.php?ma='],
    'dang giao'    => ['Đang giao',    'warn', ''],
    'hoan thanh'   => ['Hoàn thành',   'ok',   ''],
    'da huy'       => ['Đã hủy',       'danger', ''],
];

require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <form method="get" class="staff-search-bar" style="grid-template-columns:190px 1fr auto">
                <div class="field">
                    <label for="loai-tim">Phạm vi</label>
                    <select id="loai-tim" name="loai">
                        <?php foreach ($loaiMap as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"<?= $loai === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tu-khoa-nb">Từ khóa tìm kiếm nội bộ</label>
                    <input type="text" id="tu-khoa-nb" name="q" value="<?= e($q) ?>"
                           placeholder="Nhập tên sách, tác giả, ISBN, mã đơn (#1), tên/email/SĐT/ID khách hàng...">
                </div>
                <button class="btn fill" type="submit">Tìm kiếm</button>
            </form>
        </section>

        <?php if ($q === ''): ?>
            <div class="alert info">Nhập từ khóa vào ô tìm kiếm ở trên (hoặc thanh tìm kiếm trên header) để tra cứu nội bộ.</div>
        <?php elseif (!$kqSach && !$kqDon && !$kqKhach): ?>
            <div class="alert info">Không tìm thấy kết quả nội bộ phù hợp với "<?= e($q) ?>".</div>
        <?php endif; ?>

        <?php if ($kqSach): ?>
            <section class="card">
                <div class="head"><h2>Sách (<?= count($kqSach) ?>)</h2></div>
                <div style="overflow-x:auto">
                    <table>
                        <thead><tr><th>Mã</th><th>Tên sách</th><th>Tác giả / ISBN</th><th>Danh mục</th><th>Giá bán</th><th>Tồn</th><th>Trạng thái</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($kqSach as $b):
                            $ttKho = trangThaiKho((int)$b['SoLuongTon'], $NGUONG);
                        ?>
                            <tr class="<?= (string)$b['MaSach'] === $ma ? 'chon' : '' ?>">
                                <td>#<?= (int)$b['MaSach'] ?></td>
                                <td><b><?= e($b['TenSach']) ?></b></td>
                                <td><?= e($b['TacGia']) ?><span class="sub-meta"><?= e($b['ISBN'] ?: 'Chưa có ISBN') ?></span></td>
                                <td><?= e($b['TenDanhMuc']) ?></td>
                                <td class="money"><?= tien($b['GiaBan']) ?></td>
                                <td><?= (int)$b['SoLuongTon'] ?> <span class="badge <?= e($ttKho[0]) ?>"><?= e($ttKho[1]) ?></span></td>
                                <td><?= e($b['TrangThaiDuyet']) ?> / <?= e($b['TrangThai']) ?></td>
                                <td><a href="?loai=<?= urlencode($loai) ?>&q=<?= urlencode($q) ?>&ma=<?= (int)$b['MaSach'] ?>">Chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($chiTiet): $tt = trangThaiKho($chiTiet['ton'], $NGUONG); ?>
            <section class="card">
                <h2 style="margin-bottom:14px">Chi tiết sách #<?= e($chiTiet['ma']) ?></h2>
                <dl class="detail">
                    <dt>Mã sách</dt><dd>#<?= e($chiTiet['ma']) ?></dd>
                    <dt>Tên sách</dt><dd><?= e($chiTiet['ten']) ?></dd>
                    <dt>Tác giả</dt><dd><?= e($chiTiet['tacGia']) ?></dd>
                    <dt>Giá bán</dt><dd class="money"><?= tien($chiTiet['gia']) ?></dd>
                    <dt>Tồn kho</dt><dd><?= (int)$chiTiet['ton'] ?> <span class="badge <?= $tt[0] ?>"><?= $tt[1] ?></span></dd>
                </dl>
                <div class="row-actions">
                    <a class="btn fill" href="sach-sua.php?ma=<?= e($chiTiet['ma']) ?>">Sửa thông tin</a>
                    <a class="btn red" href="sach-an.php?ma=<?= e($chiTiet['ma']) ?>">Ẩn / hiện sách</a>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($kqDon): ?>
            <section class="card">
                <div class="head"><h2>Đơn hàng (<?= count($kqDon) ?>)</h2></div>
                <div style="overflow-x:auto">
                    <table>
                        <thead><tr><th>Mã đơn</th><th>Khách hàng / Người nhận</th><th>SĐT</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($kqDon as $d):
                            $ttDon = $nhanDon[$d['TrangThai']] ?? [$d['TrangThai'], 'warn', ''];
                        ?>
                            <tr>
                                <td><b>#<?= (int)$d['MaDonHang'] ?></b></td>
                                <td><?= e($d['HoTen']) ?><span class="sub-meta">Nhận: <?= e($d['TenNguoiNhan']) ?></span></td>
                                <td><?= e($d['SoDienThoaiNhan']) ?></td>
                                <td><?= e(dinhDangNgay($d['NgayDat'])) ?></td>
                                <td class="money"><?= tien($d['TongThanhToan']) ?></td>
                                <td><span class="badge <?= e($ttDon[1]) ?>"><?= e($ttDon[0]) ?></span></td>
                                <td>
                                    <?php if ($ttDon[2] !== ''): ?>
                                        <a href="<?= e($ttDon[2] . (int)$d['MaDonHang']) ?>">Mở xử lý</a>
                                    <?php else: ?>
                                        <span class="muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($kqKhach): ?>
            <section class="card">
                <div class="head"><h2>Khách hàng (<?= count($kqKhach) ?>)</h2></div>
                <div style="overflow-x:auto">
                    <table>
                        <thead><tr><th>ID</th><th>Họ tên</th><th>Email / SĐT</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                        <tbody>
                        <?php foreach ($kqKhach as $k): $khoa = $k['TrangThai'] === 'bi khoa'; ?>
                            <tr>
                                <td><b>#<?= (int)$k['MaKhachHang'] ?></b></td>
                                <td><b><?= e($k['HoTen']) ?></b><span class="sub-meta">@<?= e($k['TenDangNhap']) ?></span></td>
                                <td><?= e($k['Email']) ?><span class="sub-meta"><?= e($k['SoDienThoai'] ?: 'Chưa có SĐT') ?></span></td>
                                <td><span class="badge <?= $khoa ? 'danger' : 'ok' ?>"><?= $khoa ? 'Đã khóa' : 'Hoạt động' ?></span></td>
                                <td>
                                    <a href="khachhang-tra-cuu.php?q=<?= urlencode($k['HoTen']) ?>">Tra cứu</a> ·
                                    <a href="khachhang-khoa-tai-khoan.php?q=<?= (int)$k['MaKhachHang'] ?>">Khóa / Mở khóa</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>
