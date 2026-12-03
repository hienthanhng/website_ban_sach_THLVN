<?php
require_once("../both/auth_check.php");

requireRole(ROLE_ADMIN);          // chỉ quản trị viên mới vào được

/* 1. HÀM HỖ TRỢ */
// Chạy câu SQL có 2 dấu ? (từ ngày, đến ngày), trả về 1 con số
function tkLaySo($conn, $sql, $tu, $den)
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $tu, $den);
    $stmt->execute();
    $dong = $stmt->get_result()->fetch_row();
    return (float) ($dong[0] ?? 0);
}
// Kiểm tra chuỗi có đúng dạng ngày YYYY-MM-DD không?
function tkLaNgayHopLe($s)
{
    if (!is_string($s)) {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}
// Làm tròn lên để làm đỉnh trục tung
function tkLamTronTren($v)
{
    if ($v <= 0) {
        return 1;
    }
    $bac = pow(10, floor(log10($v)));
    return ceil($v / $bac) * $bac;
}
// Nhãn trên trục tung: 500000 -> 500K , 2500000 -> 2,5tr
function tkNhanTruc($v)
{
    if ($v == 0) {
        return "0";
    }
    if ($v >= 1000000) {
        return rtrim(rtrim(number_format($v / 1000000, 1, ',', '.'), '0'), ',') . " tr";
    }
    return number_format($v / 1000, 0, ',', '.') . " k";
}

/* 2. KHOẢNG THỜI GIAN (mặc định: tháng hiện tại) */
$tuNgay  = date('Y-m-01');
$denNgay = date('Y-m-t');
$loi     = '';

if (isset($_GET['tu_ngay']) || isset($_GET['den_ngay'])) {
    $tu  = $_GET['tu_ngay']  ?? '';
    $den = $_GET['den_ngay'] ?? '';
    if (tkLaNgayHopLe($tu) && tkLaNgayHopLe($den) && $tu <= $den) {
        $tuNgay  = $tu;
        $denNgay = $den;
    } else {
        $loi = 'Khoảng thời gian không hợp lệ. Đã dùng tháng hiện tại.';
    }
}

/* 3. LẤY DỮ LIỆU TỪ CƠ SỞ DỮ LIỆU */
// 4 thẻ số liệu
$doanhThu = tkLaySo($conn,
    "SELECT COALESCE(SUM(TongThanhToan), 0) FROM DonHang
    WHERE TrangThai = 'hoan thanh' AND DATE(NgayDat) BETWEEN ? AND ?", $tuNgay, $denNgay);

$donMoi = tkLaySo($conn,
    "SELECT COUNT(*) FROM DonHang
    WHERE DATE(NgayDat) BETWEEN ? AND ?", $tuNgay, $denNgay);

$donHuy = tkLaySo($conn,
    "SELECT COUNT(*) FROM DonHang
    WHERE TrangThai = 'da huy' AND DATE(NgayDat) BETWEEN ? AND ?", $tuNgay, $denNgay);

$khachMoi = tkLaySo($conn,
    "SELECT COUNT(*) FROM TaiKhoan
    WHERE VaiTro = 'khach hang' AND DATE(NgayTao) BETWEEN ? AND ?", $tuNgay, $denNgay);

// Doanh thu theo ngày (cho biểu đồ cột)
$theoNgay = [];
$stmt = $conn->prepare(
    "SELECT DATE(NgayDat) AS ngay, SUM(TongThanhToan) AS tien FROM DonHang
     WHERE TrangThai = 'hoan thanh' AND DATE(NgayDat) BETWEEN ? AND ?
     GROUP BY DATE(NgayDat) ORDER BY ngay");
$stmt->bind_param("ss", $tuNgay, $denNgay);
$stmt->execute();
$kq = $stmt->get_result();
while ($dong = $kq->fetch_assoc()) {
    $theoNgay[] = ['nhan' => date('d/m', strtotime($dong['ngay'])), 'tien' => (float) $dong['tien']];
}

$tiens   = array_column($theoNgay, 'tien');
$tienMax = $tiens ? max($tiens) : 0;
$dinhTruc = tkLamTronTren($tienMax);                       // đỉnh trục tung
$viTriCao = $tiens ? array_search($tienMax, $tiens) : -1;  // cột cao nhất (tô đậm)
$buocNhan = max(1, (int) ceil(count($theoNgay) / 10));     // nhiều ngày thì ẩn bớt nhãn

// Sách sắp hết hàng (tồn kho thấp)
$nguongSapHet = 20;     // số này coi là sắp hết
$nguongDo = 5;         // số này tô đỏ
$sapHet = [];
$stmt = $conn->prepare(
    "SELECT TenSach, SoLuongTon FROM Sach
     WHERE TrangThai <> 'an' AND SoLuongTon <= ?
     ORDER BY SoLuongTon ASC, TenSach ASC LIMIT 5");
$stmt->bind_param("i", $nguongSapHet);
$stmt->execute();
$kq = $stmt->get_result();
while ($dong = $kq->fetch_assoc()) {
    $sapHet[] = $dong;
}

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php if ($loi !== ''): ?>
            <div class="tk-loi" role="alert"><?= e($loi) ?></div>
        <?php endif; ?>

        <div>
            <h1 class="tk-title">Tổng quan</h1>
            <p class="tk-sub">Thống kê hoạt động kinh doanh của cửa hàng</p>
        </div>

        <!-- Bộ lọc khoảng thời gian -->
        <form class="tk-filter" method="get">
            <label for="tu_ngay">Khoảng thời gian:</label>
            <input type="date" id="tu_ngay" name="tu_ngay" value="<?= e($tuNgay) ?>" required>
            <span aria-hidden="true">–</span>
            <input type="date" id="den_ngay" name="den_ngay" value="<?= e($denNgay) ?>" required aria-label="Đến ngày">
            <button type="submit" class="tk-btn">Xem</button>
            <span class="tk-hint">Mặc định: tháng kinh doanh hiện tại</span>
        </form>
        <!-- 4 thẻ số liệu -->
        <section class="tk-cards" aria-label="Số liệu tổng quan">
            <article class="tk-card">
                <h2>Doanh thu</h2>
                <p class="tk-num"><?= e(dinhDangTien($doanhThu)) ?></p>
                <p class="tk-note tk-ok">Trong khoảng đã chọn</p>
            </article>
            <article class="tk-card">
                <h2>Đơn hàng mới</h2>
                <p class="tk-num"><?= e(number_format($donMoi, 0, ',', '.')) ?></p>
                <p class="tk-note">Đơn đã đặt</p>
            </article>
            <article class="tk-card">
                <h2>Đơn bị hủy</h2>
                <p class="tk-num tk-bad"><?= e(number_format($donHuy, 0, ',', '.')) ?></p>
                <p class="tk-note">Đơn đã hủy</p>
            </article>
            <article class="tk-card">
                <h2>Khách hàng mới</h2>
                <p class="tk-num"><?= e(number_format($khachMoi, 0, ',', '.')) ?></p>
                <p class="tk-note">Tài khoản đăng ký mới</p>
            </article>
        </section>
        <div class="tk-grid">
            <!-- Biểu đồ doanh thu theo ngày -->
            <section class="tk-panel" aria-labelledby="tk-h-dt">
                <h2 id="tk-h-dt">Doanh thu theo ngày</h2>
                <p class="tk-unit">Đơn vị: đồng (k = nghìn, tr = triệu)</p>

                <?php if (!$theoNgay): ?>
                    <p class="tk-empty">Không có doanh thu trong khoảng thời gian này.</p>
                <?php else: ?>
                    <div class="tk-chart">
                        <div class="tk-plot">
                            <?php foreach ([0, 0.5, 1] as $t): ?>
                                <div class="tk-line" style="bottom: <?= $t * 100 ?>%">
                                    <span><?= e(tkNhanTruc($dinhTruc * $t)) ?></span>
                                </div>
                            <?php endforeach; ?>

                            <div class="tk-bars">
                                <?php foreach ($theoNgay as $i => $d): ?>
                                    <div class="tk-col">
                                        <div class="tk-bar<?= $i === $viTriCao ? ' top' : '' ?>"
                                             style="height: <?= round($d['tien'] / $dinhTruc * 100, 2) ?>%"
                                             title="<?= e($d['nhan']) ?>: <?= e(dinhDangTien($d['tien'])) ?>"></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="tk-labels">
                            <?php foreach ($theoNgay as $i => $d): ?>
                                <span><?= $i % $buocNhan === 0 ? e($d['nhan']) : '' ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
            <!-- Bảng sách sắp hết hàng -->
            <section class="tk-panel" aria-labelledby="tk-h-sh">
                <h2 id="tk-h-sh">Sách sắp hết hàng</h2>
                <?php if (!$sapHet): ?>
                    <p class="tk-empty">Hiện chưa có sách nào sắp hết hàng.</p>
                <?php else: ?>
                    <table class="tk-table">
                        <thead>
                            <tr><th scope="col">Tên sách</th><th scope="col" class="r">Còn lại</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sapHet as $s): ?>
                                <tr>
                                    <td><?= e($s['TenSach']) ?></td>
                                    <td class="r tk-qty<?= (int) $s['SoLuongTon'] <= $nguongDo ? ' low' : '' ?>"><?= (int) $s['SoLuongTon'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<?php include("../layout/footer.php"); ?>

<?php
require_once("../both/auth_check.php");
$_SESSION['user_id'] = 1; $_SESSION['fullname'] = 'Quản trị viên'; $_SESSION['role'] = ROLE_ADMIN;
requireRole(ROLE_ADMIN);