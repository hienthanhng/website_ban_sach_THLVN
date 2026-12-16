<?php
// Giỏ hàng của khách hàng. Giỏ lưu trong $_SESSION['cart'] = [MaSach => SoLuong]
// (cùng cách lưu với biểu tượng giỏ hàng ở header và nút "Thêm vào giỏ" ở trang chi tiết).
require_once __DIR__ . "/../both/auth_check.php";
require_once __DIR__ . "/../functions.php";
require_once __DIR__ . "/../controllers/CtrlDatHang.php";
requireRole(ROLE_CUSTOMER);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$ctrlDatHang = new CtrlDatHang($conn);

/* 1. XỬ LÝ FORM CẬP NHẬT GIỎ & BỎ MÃ (POST -> Redirect -> GET) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = $_POST['hanh_dong'] ?? '';

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
        quayLai();
    }

    if (isset($_POST['ghi_chu']) && is_string($_POST['ghi_chu'])) {
        $_SESSION['ghi_chu_don'] = mb_substr(trim($_POST['ghi_chu']), 0, CtrlDatHang::GHI_CHU_TOI_DA);
    }

    if ($hanhDong === 'bo_ma') {
        unset($_SESSION['ma_giam_gia_checkout']);
        datThongBao('ok', 'Đã bỏ mã giảm giá.');
        quayLai();
    }

    if (in_array($hanhDong, ['xoa', 'tang', 'giam'], true)) {
        $ma = (int)($_POST['ma_sach'] ?? 0);
        if (!isset($_SESSION['cart'][$ma])) {
            datThongBao('loi', 'Sách này không có trong giỏ hàng.');
        } elseif ($hanhDong === 'xoa') {
            unset($_SESSION['cart'][$ma]);
            luuGioHangVaoCSDL($conn, (int)$_SESSION['user_id']);
            datThongBao('ok', 'Đã xóa sách khỏi giỏ hàng.');
        } else {
            // Tồn kho hiện tại của sách
            $stmt = $conn->prepare("SELECT SoLuongTon FROM Sach
                                    WHERE MaSach = ? AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'");
            $stmt->bind_param("i", $ma);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $ton = $row ? (int)$row['SoLuongTon'] : 0;
            $hienTai = (int)$_SESSION['cart'][$ma];

            if ($hanhDong === 'tang') {
                if ($hienTai >= $ton) {
                    datThongBao('loi', 'Không thể tăng thêm: đã đạt số lượng tối đa còn trong kho.');
                } else {
                    $_SESSION['cart'][$ma] = $hienTai + 1;
                    luuGioHangVaoCSDL($conn, (int)$_SESSION['user_id']);
                }
            } elseif ($hanhDong === 'giam') {
                if ($hienTai <= 1) {
                    datThongBao('loi', 'Số lượng tối thiểu là 1. Bấm "Xóa" nếu không muốn mua nữa.');
                } else {
                    $_SESSION['cart'][$ma] = $hienTai - 1;
                    luuGioHangVaoCSDL($conn, (int)$_SESSION['user_id']);
                }
            }
        }
        quayLai();
    }
}

/* 2. LẤY SÁCH TRONG GIỎ (loại bỏ sách không còn bán / hết hàng, giới hạn theo tồn kho) */
$items = [];
$daLoaiBo = false;
if ($_SESSION['cart']) {
    $in = implode(',', array_map('intval', array_keys($_SESSION['cart'])));   // toàn số nguyên -> an toàn
    $kq = $conn->query(
        "SELECT MaSach, TenSach, GiaBan, AnhBia, SoLuongTon, MaDanhMuc
         FROM Sach
         WHERE MaSach IN ($in) AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'"
    );
    $sachMap = [];
    while ($r = $kq->fetch_assoc()) {
        $sachMap[(int)$r['MaSach']] = $r;
    }
    foreach ($_SESSION['cart'] as $ma => $sl) {
        $ma = (int)$ma;
        if (!isset($sachMap[$ma]) || (int)$sachMap[$ma]['SoLuongTon'] <= 0) {
            unset($_SESSION['cart'][$ma]);
            $daLoaiBo = true;
            continue;
        }
        $sl = max(1, min((int)$sl, (int)$sachMap[$ma]['SoLuongTon']));
        $_SESSION['cart'][$ma] = $sl;
        $sachMap[$ma]['SL'] = $sl;
        $items[] = $sachMap[$ma];
    }
    if ($daLoaiBo) {
        luuGioHangVaoCSDL($conn, (int)$_SESSION['user_id']);
    }
}

/* 3. ÁP DỤNG MÃ GIẢM GIÁ TỪ GIỎ HÀNG (nếu vừa submit) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['hanh_dong'] ?? '') === 'ap_dung_ma') {
    $maCode = strtoupper(trim((string)($_POST['ma_code'] ?? '')));
    $kqMa = $ctrlDatHang->apDungMaGiamGia($maCode, $items);
    if ($kqMa['ok']) {
        $_SESSION['ma_giam_gia_checkout'] = $kqMa['maCode'];
        datThongBao('ok', 'Đã áp dụng mã "' . $kqMa['maCode'] . '" (-' . dinhDangTien($kqMa['tienGiam']) . ').');
    } else {
        unset($_SESSION['ma_giam_gia_checkout']);
        datThongBao('loi', $kqMa['loi']);
    }
    quayLai();
}

$tongSoLuong = 0;
$tongTien = 0;
foreach ($items as $it) {
    $tongSoLuong += $it['SL'];
    $tongTien += (float)$it['GiaBan'] * $it['SL'];
}

$maCodeHienTai = $_SESSION['ma_giam_gia_checkout'] ?? '';
$maApDung = null;
$tienGiam = 0.0;
if ($items && $maCodeHienTai !== '') {
    $kqPreview = $ctrlDatHang->apDungMaGiamGia($maCodeHienTai, $items);
    if ($kqPreview['ok']) {
        $maApDung = $kqPreview;
        $tienGiam = (float)$kqPreview['tienGiam'];
    } else {
        unset($_SESSION['ma_giam_gia_checkout']);
        $maCodeHienTai = '';
    }
}
$tongThanhToan = max(0.0, $tongTien - $tienGiam);
$dsMaKhaDung   = $items ? $ctrlDatHang->layMaGiamGiaKhaDung() : [];
$ghiChuNhap    = $_SESSION['ghi_chu_don'] ?? '';

$tb = layThongBao();
$breadcrumb = [['Trang chủ', 'trangchu.php'], ['Giỏ hàng', null]];
include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/gio-hang.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php include("../layout/breadcrumb.php"); ?>

        <?php if ($tb): ?>
            <div class="gh-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div>
        <?php endif; ?>
        <?php if ($daLoaiBo): ?>
            <div class="gh-flash loi" role="alert">Một số sách đã hết hàng hoặc ngừng bán nên được bỏ khỏi giỏ hàng.</div>
        <?php endif; ?>

        <div class="gh-grid">
            <!-- ===== CỘT TRÁI: GIỎ HÀNG ===== -->
            <section class="gh-card">
                <h1 class="gh-head">Giỏ hàng của bạn</h1>

                <div class="gh-body">
                    <?php if (!$items): ?>
                        <div class="gh-empty">
                            <p>Giỏ hàng của bạn đang trống.</p>
                            <a class="gh-link-btn" href="<?= BASE_URL ?>customer/danh-muc.php">Xem danh mục sách</a>
                        </div>
                    <?php else: ?>
                        <p class="gh-count">Bạn đang có <strong><?= $tongSoLuong ?> sản phẩm</strong> trong giỏ hàng</p>

                        <h2 class="gh-group">Sản phẩm thường</h2>

                        <?php foreach ($items as $it): ?>
                            <?php
                            $ma = (int)$it['MaSach'];
                            $linkCT = BASE_URL . 'customer/chi-tiet-sach.php?id=' . $ma;
                            $thanhTien = (float)$it['GiaBan'] * $it['SL'];
                            ?>
                            <div class="gh-item">
                                <div class="gh-thumb">
                                    <a href="<?= $linkCT ?>">
                                        <?php if (!empty($it['AnhBia'])): ?>
                                            <img src="<?= BASE_URL . e($it['AnhBia']) ?>" alt="<?= e($it['TenSach']) ?>"
                                                 onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'gh-noimg',textContent:'📖'}))">
                                        <?php else: ?>
                                            <div class="gh-noimg">📖</div>
                                        <?php endif; ?>
                                    </a>
                                    <form method="post" onsubmit="return confirm('Xóa sách này khỏi giỏ hàng?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="hanh_dong" value="xoa">
                                        <input type="hidden" name="ma_sach" value="<?= $ma ?>">
                                        <button type="submit" class="gh-del" title="Xóa khỏi giỏ hàng">Xóa</button>
                                    </form>
                                </div>

                                <div class="gh-info">
                                    <a class="gh-name" href="<?= $linkCT ?>" title="<?= e($it['TenSach']) ?>"><?= e($it['TenSach']) ?></a>
                                    <div class="gh-unit"><?= dinhDangTien($it['GiaBan']) ?></div>
                                </div>

                                <div class="gh-right">
                                    <div class="gh-line"><?= dinhDangTien($thanhTien) ?></div>

                                    <form method="post" class="gh-qty">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="hanh_dong" value="giam">
                                        <input type="hidden" name="ma_sach" value="<?= $ma ?>">
                                        <button type="submit" aria-label="Giảm số lượng"
                                            <?php if ($it['SL'] <= 1): ?>
                                            onclick="if(!confirm('Bạn có muốn xóa sách này khỏi giỏ hàng?')) return false; this.form.hanh_dong.value='xoa';"
                                            <?php endif; ?>>−</button>
                                        <span class="gh-qty-num"><?= (int)$it['SL'] ?></span>
                                        <button type="submit" aria-label="Tăng số lượng"
                                                onclick="this.form.hanh_dong.value='tang';">+</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="gh-note">
                            <label for="ghi_chu">Ghi chú đơn hàng</label>
                            <textarea id="ghi_chu" name="ghi_chu" form="formThanhToan" rows="4" maxlength="<?= CtrlDatHang::GHI_CHU_TOI_DA ?>"
                                      placeholder="Ví dụ: giao giờ hành chính..."><?= e($ghiChuNhap) ?></textarea>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- ===== CỘT PHẢI: THÔNG TIN ĐƠN HÀNG (THIẾT KẾ LẠI) ===== -->
            <aside class="gh-card gh-summary">
                <div class="gh-sum-head">
                    <div>
                        <h2 class="gh-sum-title">Thông tin đơn hàng</h2>
                    </div>
                    <?php if ($items): ?>
                        <span class="gh-sum-pill"><?= (int)$tongSoLuong ?> cuốn</span>
                    <?php endif; ?>
                </div>

                <?php if ($items): ?>
                    <ul class="gh-sum-items" aria-label="Tóm tắt sản phẩm">
                        <?php foreach ($items as $it): ?>
                            <li>
                                <span class="gh-sum-item-name" title="<?= e($it['TenSach']) ?>">
                                    <?= e($it['TenSach']) ?> <small>×<?= (int)$it['SL'] ?></small>
                                </span>
                                <strong><?= dinhDangTien((float)$it['GiaBan'] * $it['SL']) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <form method="post" class="gh-promo-form" id="formMaGiamGia">
                        <?= csrfField() ?>
                        <input type="hidden" name="ghi_chu" id="ghiChuSync" value="<?= e($ghiChuNhap) ?>">
                        <label for="gh_ma_code">Mã giảm giá</label>
                        <div class="gh-promo-row">
                            <input type="text" id="gh_ma_code" name="ma_code" maxlength="30"
                                   value="<?= e($maCodeHienTai) ?>" placeholder="Nhập mã (VD: QNU2026)">
                            <button type="submit" name="hanh_dong" value="ap_dung_ma" class="gh-promo-apply" id="btnGhApDung">Áp dụng</button>
                        </div>

                        <?php if ($maApDung): ?>
                            <div class="gh-promo-applied">
                                <span>✓ Đang áp dụng <strong><?= e($maApDung['maCode']) ?></strong> (−<?= dinhDangTien($tienGiam) ?>)</span>
                                <button type="submit" name="hanh_dong" value="bo_ma" class="gh-promo-remove">Bỏ mã</button>
                            </div>
                        <?php endif; ?>

                        <?php if ($dsMaKhaDung): ?>
                            <div class="gh-promo-chips">
                                <small>Mã ưu đãi hiện có:</small>
                                <div class="gh-promo-chip-list">
                                    <?php foreach ($dsMaKhaDung as $km):
                                        $giamText = $km['LoaiGiam'] === 'phan tram'
                                            ? rtrim(rtrim(number_format((float)$km['GiaTriGiam'], 2, ',', '.'), '0'), ',') . '%'
                                            : dinhDangTien($km['GiaTriGiam']);
                                    ?>
                                        <button type="button" class="gh-promo-chip" data-pick-code="<?= e($km['MaCode']) ?>">
                                            <?= e($km['MaCode']) ?> · Giảm <?= e($giamText) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </form>

                    <div class="gh-breakdown">
                        <div class="gh-line-row">
                            <span>Tạm tính (<?= (int)$tongSoLuong ?> cuốn)</span>
                            <strong><?= dinhDangTien($tongTien) ?></strong>
                        </div>
                        <?php if ($tienGiam > 0): ?>
                            <div class="gh-line-row discount">
                                <span>Giảm giá (<?= e($maApDung['maCode']) ?>)</span>
                                <strong>−<?= dinhDangTien($tienGiam) ?></strong>
                            </div>
                        <?php endif; ?>
                        <div class="gh-line-row">
                            <span>Phí vận chuyển</span>
                            <strong class="gh-free">Miễn phí</strong>
                        </div>
                    </div>

                    <div class="gh-total">
                        <div>
                            <span>Tổng thanh toán</span>
                            <small>Đã bao gồm ưu đãi (nếu có)</small>
                        </div>
                        <b><?= dinhDangTien($tongThanhToan) ?></b>
                    </div>
                <?php else: ?>
                    <div class="gh-sum-empty">
                        <p>Chưa có sản phẩm nào trong đơn hàng.</p>
                    </div>
                    <div class="gh-total">
                        <div>
                            <span>Tổng thanh toán</span>
                        </div>
                        <b>0 đ</b>
                    </div>
                <?php endif; ?>

                <form method="post" id="formThanhToan" action="<?= BASE_URL ?>customer/thanhtoan.php" class="gh-pay-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="tu_gio" value="1">
                    <button type="submit" class="gh-pay" <?= $items ? '' : 'disabled' ?>>
                        Thanh toán
                    </button>
                </form>

                <a class="gh-continue" href="<?= BASE_URL ?>trangchu.php">Chọn thêm sách</a>

                <ul class="gh-perks" aria-label="Cam kết dịch vụ">
                    <li>🚚 Giao hàng nhanh trên toàn quốc</li>
                    <li>🛡️ Hỗ trợ đổi trả nếu sách lỗi / hư hỏng</li>
                </ul>
            </aside>
        </div>
    </main>
</div>

<script>
// Đồng bộ ghi chú đơn hàng khi bấm Áp dụng / Bỏ mã ở giỏ hàng và hỗ trợ chọn nhanh chip mã giảm giá
(function () {
    var ghiChu = document.getElementById('ghi_chu');
    var ghiChuSync = document.getElementById('ghiChuSync');
    var formMa = document.getElementById('formMaGiamGia');
    if (formMa && ghiChu && ghiChuSync) {
        formMa.addEventListener('submit', function () {
            ghiChuSync.value = ghiChu.value;
        });
    }
    document.querySelectorAll('.gh-promo-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            var inp = document.getElementById('gh_ma_code');
            var btn = document.getElementById('btnGhApDung');
            if (inp && btn) {
                inp.value = chip.getAttribute('data-pick-code') || '';
                btn.click();
            }
        });
    });
})();
</script>

<?php include("../layout/footer.php"); ?>
