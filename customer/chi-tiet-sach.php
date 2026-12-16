<?php
// Chi tiết sách: khách ghé thăm và khách hàng đều xem được -> KHÔNG gọi checkSession().
// URL: customer/chi-tiet-sach.php?id=<MaSach>
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";

$maSach = (int)($_GET['id'] ?? 0);

/* 1. LẤY SÁCH (chỉ sách đang bán và đã được duyệt) */
$stmt = $conn->prepare(
    "SELECT s.MaSach, s.TenSach, s.TacGia, s.NhaXuatBan, s.NamXuatBan, s.GiaBan,
            s.SoLuongTon, s.MoTa, s.AnhBia, s.MaDanhMuc, d.TenDanhMuc
     FROM Sach s
     JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
     WHERE s.MaSach = ? AND s.TrangThai = 'dang ban' AND s.TrangThaiDuyet = 'da duyet'"
);
$stmt->bind_param("i", $maSach);
$stmt->execute();
$sach = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* 2. XỬ LÝ "THÊM VÀO GIỎ HÀNG" (POST -> Redirect -> GET) */
if ($sach && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['user_id'])) {
        // Chưa đăng nhập -> chuyển sang trang đăng nhập
        header("Location: " . BASE_URL . "both/login.php");
        exit();
    }
    if (($_SESSION['role'] ?? '') !== ROLE_CUSTOMER) {
        datThongBao('loi', 'Chỉ tài khoản khách hàng mới thêm được sách vào giỏ hàng.');
    } elseif (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } else {
        $ton      = (int)$sach['SoLuongTon'];
        $soLuong  = max(1, (int)($_POST['so_luong'] ?? 1));   // mặc định 1
        $daCo     = (int)($_SESSION['cart'][$maSach] ?? 0);

        if ($ton <= 0) {
            datThongBao('loi', 'Sách đã hết hàng.');
        } elseif ($daCo >= $ton) {
            datThongBao('loi', 'Giỏ hàng đã có tối đa số lượng còn trong kho.');
        } else {
            $them = min($soLuong, $ton - $daCo);
            $_SESSION['cart'][$maSach] = $daCo + $them;
            luuGioHangVaoCSDL($conn, (int)$_SESSION['user_id']);
            datThongBao('ok', 'Đã thêm ' . $them . ' cuốn vào giỏ hàng.');
        }
    }
    quayLai('id=' . $maSach);
}

/* 3. ĐÁNH GIÁ & BÌNH LUẬN */
$tongDanhGia = 0;
$diemTB = 0;
$dsDanhGia = [];
if ($sach) {
    $st = $conn->prepare("SELECT COUNT(*) AS n, AVG(SoSao) AS tb FROM DanhGia WHERE MaSach = ?");
    $st->bind_param("i", $maSach);
    $st->execute();
    $tk = $st->get_result()->fetch_assoc();
    $st->close();
    $tongDanhGia = (int)$tk['n'];
    $diemTB = $tongDanhGia > 0 ? round((float)$tk['tb'], 1) : 0;

    $st = $conn->prepare(
        "SELECT dg.SoSao, dg.NoiDung, dg.NgayDanhGia, kh.HoTen
         FROM DanhGia dg
         JOIN KhachHang kh ON kh.MaKhachHang = dg.MaKhachHang
         WHERE dg.MaSach = ?
         ORDER BY dg.NgayDanhGia DESC"
    );
    $st->bind_param("i", $maSach);
    $st->execute();
    $dsDanhGia = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
}

/* 3b. SẢN PHẨM CÙNG LOẠI (cùng danh mục, trừ chính cuốn này) */
$cungLoai = [];
if ($sach) {
    $st = $conn->prepare(
        "SELECT MaSach, TenSach, TacGia, GiaBan, AnhBia, SoLuongTon
         FROM Sach
         WHERE MaDanhMuc = ? AND MaSach <> ?
           AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'
         ORDER BY NgayTao DESC
         LIMIT 4"
    );
    $st->bind_param("ii", $sach['MaDanhMuc'], $maSach);
    $st->execute();
    $cungLoai = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
}

/* 4. THANH ĐIỀU HƯỚNG */
if ($sach) {
    $breadcrumb = [
        ['Trang chủ', 'trangchu.php'],
        ['Danh mục', 'customer/danh-muc.php'],
        [$sach['TenDanhMuc'], 'customer/tim-kiem.php?the_loai=' . (int)$sach['MaDanhMuc']],
        [$sach['TenSach'], null],
    ];
} else {
    http_response_code(404);
    $breadcrumb = [['Trang chủ', 'trangchu.php'], ['Danh mục', 'customer/danh-muc.php'], ['Không tìm thấy sách', null]];
}

$tb = layThongBao();
include("../layout/header.php");

// Hàm vẽ sao: 4 -> ★★★★☆
function veSao($so) { $so = max(0, min(5, (int)round($so))); return str_repeat('★', $so) . str_repeat('☆', 5 - $so); }
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/danh-muc.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/chi-tiet-sach.css">
<style>
.ct-qty-btn.minus, .ct-qty-btn.plus { background:#6b7280 !important; }
.ct-qty-btn.minus:hover, .ct-qty-btn.plus:hover { background:#4b5563 !important; }
.ct-qty-btn[disabled] { background:#c9d3df !important; }
</style>

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php include("../layout/breadcrumb.php"); ?>

        <?php if ($tb): ?>
            <div class="ct-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div>
        <?php endif; ?>

        <?php if (!$sach): ?>
           <div class="ct-box ct-empty">
                <p>Không tìm thấy sách này hoặc sách hiện không được bán.</p>
                <a class="ct-btn" href="<?= BASE_URL ?>customer/danh-muc.php">← Về danh mục</a>
            </div>
        <?php else: ?>
            <?php $conHang = (int)$sach['SoLuongTon'] > 0; ?>

            <!-- THÔNG TIN SÁCH -->
            <section class="ct-box ct-main">
                <div class="ct-cover">
                    <?php if (!empty($sach['AnhBia'])): ?>
                        <img src="<?= BASE_URL . e($sach['AnhBia']) ?>" alt="<?= e($sach['TenSach']) ?>"
                             onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'ct-noimg',textContent:'📖'}))">
                    <?php else: ?>
                        <div class="ct-noimg">📖</div>
                    <?php endif; ?>
                </div>

                <div class="ct-info">
                    <h1><?= e($sach['TenSach']) ?></h1>

                    <div class="ct-rating">
                        <?php if ($tongDanhGia > 0): ?>
                            <span class="ct-stars"><?= veSao($diemTB) ?></span>
                            <strong><?= e($diemTB) ?></strong>/5 · <?= $tongDanhGia ?> đánh giá
                        <?php else: ?>
                            <span class="ct-muted">Chưa có đánh giá</span>
                        <?php endif; ?>
                    </div>

                    <div class="ct-price"><?= dinhDangTien($sach['GiaBan']) ?></div>

                    <table class="ct-table">
                        <tr><th>Tác giả</th><td><?= e($sach['TacGia'] ?: 'Đang cập nhật') ?></td></tr>
                        <tr><th>Nhà xuất bản</th><td><?= e($sach['NhaXuatBan'] ?: 'Đang cập nhật') ?></td></tr>
                        <tr><th>Năm xuất bản</th><td><?= $sach['NamXuatBan'] ? (int)$sach['NamXuatBan'] : 'Đang cập nhật' ?></td></tr>
                        <tr><th>Danh mục</th>
                            <td><a href="<?= BASE_URL ?>customer/tim-kiem.php?the_loai=<?= (int)$sach['MaDanhMuc'] ?>"><?= e($sach['TenDanhMuc']) ?></a></td></tr>
                        <tr><th>Tình trạng</th>
                            <td>
                                <?php if ($conHang): ?>
                                    <span class="ct-tag ok">Còn hàng</span> (còn <?= (int)$sach['SoLuongTon'] ?> cuốn)
                                <?php else: ?>
                                    <span class="ct-tag het">Hết hàng</span>
                                <?php endif; ?>
                            </td></tr>
                    </table>

                    <form method="post" class="ct-buy">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int)$sach['MaSach'] ?>">
                        <?php $tat = $conHang ? '' : 'disabled'; ?>

                        <div class="ct-buy-row">
                            <label for="so_luong">Số lượng</label>
                            <div class="ct-qty" data-max="<?= max(1, (int)$sach['SoLuongTon']) ?>">
                                <button type="button" class="ct-qty-btn minus" aria-label="Giảm số lượng" <?= $tat ?>>−</button>
                                <input type="number" id="so_luong" name="so_luong" value="1" min="1"
                                       max="<?= max(1, (int)$sach['SoLuongTon']) ?>" <?= $tat ?>>
                                <button type="button" class="ct-qty-btn plus" aria-label="Tăng số lượng" <?= $tat ?>>+</button>
                            </div>
                        </div>

                        <div class="ct-actions">
                            <button type="submit" class="ct-btn ct-btn-outline" <?= $tat ?>>
                                <?= $conHang ? 'Thêm vào giỏ hàng' : 'Hết hàng' ?>
                            </button>
                            <?php if ($conHang): ?>
                                <button type="submit" class="ct-btn" formaction="<?= BASE_URL ?>customer/thanhtoan.php">Mua</button>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php if (empty($_SESSION['user_id']) && $conHang): ?>
                        <p class="ct-note">Bạn cần <a href="<?= BASE_URL ?>both/login.php">đăng nhập</a> để thêm sách vào giỏ hàng.</p>
                    <?php endif; ?>
                </div>
            </section>

            <!-- SẢN PHẨM CÙNG LOẠI -->
            <section class="ct-box">
                <h2>Sản phẩm cùng loại</h2>
                <?php if (!$cungLoai): ?>
                    <p class="ct-muted">Chưa có sản phẩm cùng loại.</p>
                <?php else: ?>
                    <div class="dm-grid ct-related">
                        <?php foreach ($cungLoai as $sp): ?>
                            <a class="dm-card" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=<?= (int)$sp['MaSach'] ?>">
                                <?php if (!empty($sp['AnhBia'])): ?>
                                    <img src="<?= BASE_URL . e($sp['AnhBia']) ?>" alt="<?= e($sp['TenSach']) ?>"
                                         style="width:100%;height:150px;object-fit:contain;"
                                         onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'dm-card-icon',textContent:'📖'}))">
                                <?php else: ?>
                                    <div class="dm-card-icon">📖</div>
                                <?php endif; ?>
                                <h3><?= e($sp['TenSach']) ?></h3>
                                <p class="dm-description">
                                    <?= e($sp['TacGia']) ?><br>
                                    <b class="ct-rel-price"><?= dinhDangTien($sp['GiaBan']) ?></b><br>
                                    <?= (int)$sp['SoLuongTon'] > 0 ? 'Còn hàng' : 'Hết hàng' ?>
                                </p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- MÔ TẢ -->
            <section class="ct-box">
                <h2>Mô tả sách</h2>
                <p class="ct-desc"><?= $sach['MoTa'] ? nl2br(e($sach['MoTa'])) : '<span class="ct-muted">Chưa có mô tả.</span>' ?></p>
            </section>

            <!-- ĐÁNH GIÁ & BÌNH LUẬN -->
            <section class="ct-box">
                <h2>Đánh giá &amp; bình luận (<?= $tongDanhGia ?>)</h2>
                <?php if (!$dsDanhGia): ?>
                    <p class="ct-muted">Chưa có đánh giá nào cho cuốn sách này.</p>
                <?php else: ?>
                    <?php foreach ($dsDanhGia as $dg): ?>
                        <div class="ct-review">
                            <div class="ct-review-head">
                                <strong><?= e($dg['HoTen']) ?></strong>
                                <span class="ct-stars"><?= veSao($dg['SoSao']) ?></span>
                                <small><?= e(date('d/m/Y', strtotime($dg['NgayDanhGia']))) ?></small>
                            </div>
                            <?php if (trim((string)$dg['NoiDung']) !== ''): ?>
                                <p><?= nl2br(e($dg['NoiDung'])) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
</div>

<script>
// Nút − / + cho ô số lượng
document.querySelectorAll('.ct-qty').forEach(function (box) {
    var inp = box.querySelector('input');
    var max = parseInt(box.dataset.max, 10) || 1;
    function chinh(v) {
        v = parseInt(v, 10);
        if (isNaN(v) || v < 1) v = 1;
        if (v > max) v = max;
        inp.value = v;
    }
    box.querySelector('.minus').addEventListener('click', function () { chinh((parseInt(inp.value, 10) || 1) - 1); });
    box.querySelector('.plus').addEventListener('click', function () { chinh((parseInt(inp.value, 10) || 1) + 1); });
    inp.addEventListener('change', function () { chinh(inp.value); });
});
</script>

<?php include("../layout/footer.php"); ?>
