<?php
/* ============================================================
   TRANG CHỦ NHÂN VIÊN
   - Dùng chung đầu trang/menu (inc/dau.php) và chân trang (inc/cuoi.php).
   - Số liệu được tính từ dữ liệu mẫu trong inc/du-lieu.php.
   ============================================================ */
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Trang chủ nhân viên';
$khongTieuDe = true;   // trang chủ dùng banner riêng, không in tiêu đề mặc định

$donChoXuLy = array_values(array_filter($donHangs, function ($d) { return $d['trangThai'] === 'cho'; }));
$canhBaoKho = array_values(array_filter($sachs, function ($s) use ($NGUONG) { return $s['ton'] <= $NGUONG; }));

// 4 thẻ thống kê (màu: xanh, cam, do, luc)
$thongKe = [
    ['so' => count($donChoXuLy), 'nhan' => 'Đơn chờ xác nhận',        'mau' => 'xanh', 'link' => 'Xem danh sách →',    'href' => 'donhang-xac-nhan.php'],
    ['so' => count($canhBaoKho), 'nhan' => 'Sách sắp hết / hết hàng', 'mau' => 'cam',  'link' => 'Xem tồn kho →',      'href' => 'kho-xem-ton-kho.php'],
    ['so' => count($doiTras),    'nhan' => 'Đổi trả chờ xử lý',       'mau' => 'do',   'link' => 'Xử lý đổi trả →',    'href' => 'khachhang-xu-ly-doi-tra.php'],
    ['so' => count($hoTros),     'nhan' => 'Hỗ trợ chưa phản hồi',    'mau' => 'luc',  'link' => 'Hỗ trợ và tư vấn →', 'href' => 'khachhang-ho-tro-tu-van.php'],
];

// Yêu cầu mới: lấy từ danh sách đổi trả và hỗ trợ
$yeuCauMoi = [];
foreach (array_slice($doiTras, 0, 2) as $d) {
    $yeuCauMoi[] = ['loai' => 'Đổi trả', 'tieuDe' => 'Đổi trả – #' . $d['donHang'], 'moTa' => $d['lyDo'], 'href' => 'khachhang-xu-ly-doi-tra.php'];
}
foreach (array_slice($hoTros, 0, 1) as $h) {
    $yeuCauMoi[] = ['loai' => 'Hỗ trợ', 'tieuDe' => 'Hỗ trợ – ' . $h['khach'], 'moTa' => $h['noiDung'], 'href' => 'khachhang-ho-tro-tu-van.php'];
}
$tongViec = array_sum(array_column($thongKe, 'so'));

require __DIR__ . '/inc/dau.php';

?>
        <section class="banner">
            <div>
                <p>Hôm nay bạn có <?= (int)$tongViec ?> việc cần xử lý.</p>
                <a class="btn" href="donhang-xac-nhan.php">Xem đơn chờ xác nhận</a>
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
                <a class="pill fill" href="sach-them.php">+ Thêm sách mới</a>
                <a class="pill" href="kho-lap-phieu-nhap.php">Lập phiếu nhập</a>
                <a class="pill" href="kho-lap-phieu-xuat.php">Lập phiếu xuất</a>
                <a class="pill" href="kho-lap-phieu-kiem-ke.php">Lập phiếu kiểm kê</a>
            </div>
        </section>

        <section class="cols">
            <!-- Bảng đơn hàng -->
            <div class="card">
                <div class="head"><h2>Đơn hàng chờ xử lý</h2><a href="donhang-xac-nhan.php">Xem tất cả</a></div>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($donChoXuLy as $dh): ?>
                            <tr>
                                <td>#<?= e($dh['ma']) ?></td>
                                <td><?= e($dh['khach']) ?></td>
                                <td><?= e($dh['ngay']) ?></td>
                                <td class="money"><?= tien(tongDon($dh, $sachs)) ?></td>
                                <td><span class="badge warn">Chờ xử lý</span></td>
                                <td><a href="donhang-xac-nhan.php?ma=<?= urlencode($dh['ma']) ?>">Xem chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Cột phải -->
            <div class="col">
                <div class="card">
                    <div class="head"><h2>Cảnh báo tồn kho</h2><a href="kho-xem-ton-kho.php">Xem tồn kho</a></div>
                    <ul class="list">
                        <?php foreach ($canhBaoKho as $s): $tt = trangThaiKho($s['ton'], $NGUONG); ?>
                            <li>
                                <div><b><?= e($s['ten']) ?></b><small>Còn lại: <?= (int)$s['ton'] ?></small></div>
                                <span class="badge <?= e($tt[0]) ?>"><?= e($tt[1]) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="card">
                    <div class="head"><h2>Yêu cầu mới cần xử lý</h2></div>
                    <ul class="list">
                        <?php foreach ($yeuCauMoi as $y): ?>
                            <li>
                                <div><b><a href="<?= e($y['href']) ?>"><?= e($y['tieuDe']) ?></a></b><small><?= e($y['moTa']) ?></small></div>
                                <span class="badge <?= $y['loai'] === 'Đổi trả' ? 'danger' : 'ok' ?>"><?= e($y['loai']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </section>
<?php require __DIR__ . '/inc/cuoi.php'; ?>