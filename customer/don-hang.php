<?php
// Trang theo dõi đơn hàng của khách hàng: xem tất cả đơn, hủy đơn trước khi giao,
// xác nhận đã nhận hàng khi đang giao, đánh giá và gửi yêu cầu đổi/trả hàng (có lý do) sau khi nhận hàng.
require_once __DIR__ . "/../both/auth_check.php";
require_once __DIR__ . "/../functions.php";
require_once __DIR__ . "/../controllers/CtrlThongBao.php";
require_once __DIR__ . "/../controllers/CtrlDatHang.php";
requireRole(ROLE_CUSTOMER);

$maKhachHang = (int) $_SESSION['user_id'];
$ctrlTB = new CtrlThongBao($conn);
$ctrlDH = new CtrlDatHang($conn);

$tabHopLe = ['tat_ca', 'cho', 'xac_nhan', 'dang_giao', 'thanh_cong', 'that_bai'];
$tabReq   = is_string($_REQUEST['tab'] ?? null) ? $_REQUEST['tab'] : 'tat_ca';
$tab      = in_array($tabReq, $tabHopLe, true) ? $tabReq : 'tat_ca';

$donMo      = max(0, (int)($_GET['don'] ?? 0));
$danhGiaDon = max(0, (int)($_GET['danh_gia_don'] ?? 0));

/* XỬ LÝ FORM POST (PRG) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong  = $_POST['hanh_dong'] ?? '';
    $maDonPost = max(0, (int)($_POST['ma_don_hang'] ?? 0));
    $queryThem = $tab !== 'tat_ca' ? 'tab=' . urlencode($tab) : '';

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
    } elseif ($hanhDong === 'huy_don') {
        $lyDoHuy = is_string($_POST['ly_do_huy'] ?? null) ? $_POST['ly_do_huy'] : '';
        [$ok, $msg] = $ctrlDH->huyDon($maKhachHang, $maDonPost, $lyDoHuy);
        datThongBao($ok ? 'ok' : 'loi', $msg);
    } elseif ($hanhDong === 'xac_nhan_nhan_hang') {
        [$ok, $msg] = $ctrlTB->xacNhanDaNhanHang($maKhachHang, $maDonPost);
        datThongBao($ok ? 'ok' : 'loi', $msg);
        if ($ok) {
            $ctrlTB->danhDauDaDoc($maKhachHang, 'dh_' . $maDonPost . '_dang_giao');
            header("Location: " . BASE_URL . "customer/don-hang.php?tab=thanh_cong&danh_gia_don=" . $maDonPost);
            exit();
        }
        $queryThem = ($queryThem ? $queryThem . '&' : '') . 'don=' . $maDonPost;
    } elseif ($hanhDong === 'gui_doi_tra') {
        $loai       = is_string($_POST['loai_yeu_cau'] ?? null) ? $_POST['loai_yeu_cau'] : 'tra hang';
        $lyDo       = is_string($_POST['ly_do'] ?? null) ? $_POST['ly_do'] : '';
        $chonSach   = is_array($_POST['chon_sach'] ?? null) ? $_POST['chon_sach'] : [];
        $soLuongRaw = is_array($_POST['so_luong'] ?? null) ? $_POST['so_luong'] : [];
        $soLuongChon = [];
        foreach ($chonSach as $maS) {
            $maS = (int)$maS;
            if ($maS > 0) {
                $soLuongChon[$maS] = max(1, (int)($soLuongRaw[$maS] ?? 1));
            }
        }
        [$ok, $msg] = $ctrlTB->guiYeuCauDoiTra($maKhachHang, $maDonPost, $loai, $lyDo, $soLuongChon);
        datThongBao($ok ? 'ok' : 'loi', $msg);
        $queryThem = ($queryThem ? $queryThem . '&' : '') . 'don=' . $maDonPost;
    } elseif ($hanhDong === 'gui_danh_gia') {
        $danhGiaRaw = is_array($_POST['danh_gia'] ?? null) ? $_POST['danh_gia'] : [];
        [$ok, $msg] = $ctrlTB->luuDanhGiaDonHang($maKhachHang, $maDonPost, $danhGiaRaw);
        datThongBao($ok ? 'ok' : 'loi', $msg);
        $queryThem = ($queryThem ? $queryThem . '&' : '') . 'danh_gia_don=' . $maDonPost;
    }
    quayLai($queryThem);
}

$dsDon = $ctrlTB->layDonHangCuaKhach($maKhachHang);
$dem = ['tat_ca' => count($dsDon), 'cho' => 0, 'xac_nhan' => 0, 'dang_giao' => 0, 'thanh_cong' => 0, 'that_bai' => 0];
foreach ($dsDon as $d) {
    $m = CtrlThongBao::TRANG_THAI_DON[$d['TrangThai']] ?? null;
    if ($m && isset($dem[$m['tab']])) {
        $dem[$m['tab']]++;
    }
}

$dsHienThi = array_values(array_filter($dsDon, function ($d) use ($tab) {
    if ($tab === 'tat_ca') {
        return true;
    }
    $m = CtrlThongBao::TRANG_THAI_DON[$d['TrangThai']] ?? null;
    return $m && $m['tab'] === $tab;
}));

$tabs = [
    ['tat_ca',     'Tất cả',             $dem['tat_ca']],
    ['cho',        'Chờ xác nhận',       $dem['cho']],
    ['xac_nhan',   'Đã xác nhận',        $dem['xac_nhan']],
    ['dang_giao',  'Đang giao',          $dem['dang_giao']],
    ['thanh_cong', 'Giao thành công',    $dem['thanh_cong']],
    ['that_bai',   'Đã hủy / Thất bại',  $dem['that_bai']],
];

$tbFlash    = layThongBao();
$tieuDe     = 'Đơn hàng của tôi';
$breadcrumb = [['Trang chủ', 'trangchu.php'], ['Đơn hàng của tôi', null]];
include __DIR__ . "/../layout/header.php";
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-bao.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/don-hang.css">

<div class="layout">
    <?php include __DIR__ . "/../layout/sidebar.php"; ?>

    <main class="main">
        <?php include __DIR__ . "/../layout/breadcrumb.php"; ?>

        <div class="tb-page">
            <section class="tb-banner">
                <div>
                    <span>THEO DÕI ĐƠN HÀNG</span>
                    <h1>Đơn hàng của bạn</h1>
                    <p>Kiểm tra tiến trình giao hàng, xác nhận nhận hàng, đánh giá sách hoặc gửi yêu cầu trả hàng.</p>
                </div>
                <div class="tb-banner-icon" aria-hidden="true">📦</div>
            </section>

            <div class="dh-rule-note">
                <strong>Lưu ý chính sách:</strong> Bạn chỉ có thể <strong>hủy đơn hàng</strong> khi đơn chưa được chuyển sang trạng thái <em>Đang giao</em>. Sau khi nhận hàng thành công, nếu sản phẩm có vấn đề bạn có thể gửi <strong>yêu cầu trả / đổi hàng kèm lý do</strong>.
            </div>

            <?php if ($tbFlash): ?>
                <div class="tb-flash <?= e($tbFlash[0]) ?>" role="alert"><?= e($tbFlash[1]) ?></div>
            <?php endif; ?>

            <nav class="tb-tabs" aria-label="Lọc đơn hàng">
                <?php foreach ($tabs as [$khoa, $nhan, $so]): ?>
                    <a class="tb-tab<?= $tab === $khoa ? ' active' : '' ?>"
                       href="<?= BASE_URL ?>customer/don-hang.php<?= $khoa === 'tat_ca' ? '' : '?tab=' . e($khoa) ?>">
                        <span><?= e($nhan) ?></span>
                        <span class="tb-tab-count"><?= (int)$so ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if (!$dsHienThi): ?>
                <div class="tb-empty">
                    <span>📦</span>
                    <h2>Chưa có đơn hàng nào</h2>
                    <p>Bạn chưa có đơn hàng nào trong mục này.</p>
                    <a class="tb-btn-sm" href="<?= BASE_URL ?>trangchu.php">Mua sách ngay</a>
                </div>
            <?php else: ?>
                <div class="tb-list">
                    <?php foreach ($dsHienThi as $don):
                        $maDH   = (int)$don['MaDonHang'];
                        $meta   = CtrlThongBao::TRANG_THAI_DON[$don['TrangThai']] ?? ['nhan' => $don['TrangThai'], 'lop' => 'cho', 'icon' => '📦', 'tieuDe' => 'Đơn hàng'];
                        $ptTT   = CtrlThongBao::PHUONG_THUC_TT[$don['PhuongThucThanhToan']] ?? $don['PhuongThucThanhToan'];
                        $ttTT   = CtrlThongBao::TRANG_THAI_TT[$don['TrangThaiThanhToan']] ?? $don['TrangThaiThanhToan'];
                        $doiTra = $don['doiTra'] ?? null;
                        $khoaNhanHang = $doiTra && in_array($doiTra['TrangThai'], ['cho duyet', 'chap nhan', 'hoan tat'], true);
                        $coTheHuy     = in_array($don['TrangThai'], ['cho xac nhan', 'da xac nhan'], true);
                        $laDangGiao   = $don['TrangThai'] === 'dang giao';
                        $laHoanThanh  = $don['TrangThai'] === 'hoan thanh';
                        $moPanel      = $donMo === $maDH;
                        $moDG         = $laHoanThanh && ($danhGiaDon === $maDH);
                    ?>
                        <article class="tb-card" id="don-<?= $maDH ?>">
                            <div class="tb-icon <?= e($meta['lop']) ?>" aria-hidden="true"><?= $meta['icon'] ?></div>
                            <div class="tb-body">
                                <div class="tb-head">
                                    <div class="tb-title-wrap">
                                        <span class="tb-tag <?= e($meta['lop']) ?>"><?= e($meta['nhan']) ?></span>
                                        <strong style="color:var(--blue-900)">Đơn hàng #<?= $maDH ?></strong>
                                    </div>
                                    <span class="tb-time">Đặt lúc <?= e(date('d/m/Y H:i', strtotime($don['NgayDat']))) ?></span>
                                </div>

                                <div class="tb-order-meta">
                                    <span>Người nhận: <strong><?= e($don['TenNguoiNhan']) ?></strong> (<?= e($don['SoDienThoaiNhan']) ?>)</span>
                                    <span>Địa chỉ: <strong><?= e($don['DiaChiGiao']) ?></strong></span>
                                    <span>Thanh toán: <strong><?= e($ptTT) ?></strong> · <strong><?= e($ttTT) ?></strong></span>
                                    <span>Tạm tính: <strong><?= e(dinhDangTien($don['TongTienHang'])) ?></strong></span>
                                    <?php if ((float)$don['TienGiam'] > 0): ?>
                                        <span>Giảm giá<?= !empty($don['MaCodeGiamGia']) ? ' (' . e($don['MaCodeGiamGia']) . ')' : '' ?>: <strong>−<?= e(dinhDangTien($don['TienGiam'])) ?></strong></span>
                                    <?php endif; ?>
                                    <span>Tổng thanh toán: <strong class="tb-order-price"><?= e(dinhDangTien($don['TongThanhToan'])) ?></strong></span>
                                    <?php if (trim((string)$don['GhiChu']) !== ''): ?>
                                        <span>Ghi chú: <strong><?= e($don['GhiChu']) ?></strong></span>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($don['sanPham'])): ?>
                                    <table class="dh-items-table">
                                        <thead><tr><th>Sách</th><th class="r">Đơn giá</th><th class="r">SL</th><th class="r">Thành tiền</th></tr></thead>
                                        <tbody>
                                        <?php foreach ($don['sanPham'] as $sp): ?>
                                            <tr>
                                                <td><a class="tb-link" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=<?= (int)$sp['MaSach'] ?>"><?= e($sp['TenSach']) ?></a></td>
                                                <td class="r"><?= e(dinhDangTien($sp['DonGia'])) ?></td>
                                                <td class="r">×<?= (int)$sp['SoLuong'] ?></td>
                                                <td class="r"><strong><?= e(dinhDangTien($sp['ThanhTien'])) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>

                                <?php if ($doiTra):
                                    $ttDT = CtrlThongBao::TRANG_THAI_DOI_TRA[$doiTra['TrangThai']] ?? ['nhan' => $doiTra['TrangThai'], 'lop' => 'cho'];
                                    $loaiText = $doiTra['LoaiYeuCau'] === 'doi hang' ? 'Đổi hàng' : 'Trả hàng';
                                ?>
                                    <div class="tb-return-status <?= e($ttDT['lop']) ?>">
                                        <div>
                                            <span class="tb-tag <?= e($ttDT['lop']) ?>"><?= e($ttDT['nhan']) ?></span>
                                            <strong> Yêu cầu <?= e($loaiText) ?> #<?= (int)$doiTra['MaYeuCauDoiTra'] ?></strong>
                                            (gửi lúc <?= e(date('d/m/Y H:i', strtotime($doiTra['NgayTao']))) ?>)
                                        </div>
                                        <p><strong>Lý do:</strong> <?= e($doiTra['LyDo']) ?></p>
                                        <?php if (trim((string)$doiTra['GhiChuXuLy']) !== ''): ?>
                                            <p><strong>Phản hồi nhân viên:</strong> <?= e($doiTra['GhiChuXuLy']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($coTheHuy): ?>
                                    <details class="tb-action-box">
                                        <summary>Hủy đơn hàng (chỉ hủy được trước khi giao)</summary>
                                        <form method="post" class="tb-panel-inner" onsubmit="return confirm('Xác nhận hủy đơn hàng #<?= $maDH ?>?');">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                            <input type="hidden" name="ma_don_hang" value="<?= $maDH ?>">
                                            <div class="tb-field">
                                                <label for="dh-huy-<?= $maDH ?>">Lý do hủy đơn</label>
                                                <input type="text" id="dh-huy-<?= $maDH ?>" name="ly_do_huy" maxlength="300"
                                                       class="tb-textarea" placeholder="Ví dụ: Đặt nhầm sách, đổi địa chỉ nhận...">
                                            </div>
                                            <button type="submit" name="hanh_dong" value="huy_don" class="tb-btn-return">Hủy đơn hàng</button>
                                        </form>
                                    </details>
                                <?php endif; ?>

                                <?php if ($laDangGiao && !$khoaNhanHang): ?>
                                    <details class="tb-action-box" id="panel-don-<?= $maDH ?>" <?= $moPanel ? 'open' : '' ?>>
                                        <summary>✔ Xác nhận đã nhận được hàng</summary>
                                        <form method="post" class="tb-panel-inner">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                            <input type="hidden" name="ma_don_hang" value="<?= $maDH ?>">
                                            <p style="margin:0;font-size:13px;color:var(--text-2)">
                                                Đơn đang trên đường giao nên không thể hủy đơn lúc này.
                                            </p>
                                            <button type="submit" name="hanh_dong" value="xac_nhan_nhan_hang" class="tb-btn-confirm">
                                                Đã nhận được hàng
                                            </button>
                                        </form>
                                    </details>
                                <?php endif; ?>

                                <?php if ($laHoanThanh):
                                    $daDanhGiaHet = true;
                                    foreach ($don['sanPham'] as $spCheck) {
                                        if (empty($spCheck['danhGia'])) { $daDanhGiaHet = false; break; }
                                    }
                                ?>
                                    <?php if (!empty($don['sanPham'])): ?>
                                        <details class="tb-review-panel" id="danh-gia-don-<?= $maDH ?>" <?= $moDG ? 'open' : '' ?>>
                                            <summary><?= $daDanhGiaHet ? 'Đánh giá sản phẩm' : 'Đánh giá sao & bình luận sản phẩm' ?></summary>
                                            <form method="post" class="tb-panel-inner">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                                <input type="hidden" name="ma_don_hang" value="<?= $maDH ?>">
                                                <?php foreach ($don['sanPham'] as $sp):
                                                    $maSachSp = (int)$sp['MaSach'];
                                                    $dgCu     = $sp['danhGia'] ?? null;
                                                    $saoCu    = $dgCu ? (int)$dgCu['SoSao'] : 0;
                                                    $ndCu     = $dgCu ? (string)($dgCu['NoiDung'] ?? '') : '';
                                                ?>
                                                    <div class="tb-review-item">
                                                        <div class="tb-review-book-head">
                                                            <strong><?= e($sp['TenSach']) ?> (×<?= (int)$sp['SoLuong'] ?>)</strong>
                                                            <?php if ($dgCu): ?><span class="tb-reviewed-badge">Đã đánh giá ★ <?= $saoCu ?>/5</span><?php endif; ?>
                                                        </div>
                                                        <div class="tb-stars-wrap">
                                                            <div class="tb-stars">
                                                                <?php for ($sao = 5; $sao >= 1; $sao--):
                                                                    $inputId = "dh-sao-{$maDH}-{$maSachSp}-{$sao}";
                                                                ?>
                                                                    <input type="radio" id="<?= $inputId ?>" name="danh_gia[<?= $maSachSp ?>][so_sao]" value="<?= $sao ?>" <?= $saoCu === $sao ? 'checked' : '' ?>>
                                                                    <label for="<?= $inputId ?>" title="<?= $sao ?> sao">★</label>
                                                                <?php endfor; ?>
                                                            </div>
                                                            <span class="tb-star-hint"><?= $saoCu > 0 ? $saoCu . ' / 5 sao' : 'Chọn số sao (1–5)' ?></span>
                                                        </div>
                                                        <textarea class="tb-textarea" name="danh_gia[<?= $maSachSp ?>][noi_dung]" rows="2" maxlength="1000" placeholder="Nhận xét về cuốn sách..."><?= e($ndCu) ?></textarea>
                                                    </div>
                                                <?php endforeach; ?>
                                                <button type="submit" name="hanh_dong" value="gui_danh_gia" class="tb-btn-confirm">
                                                    ★ <?= $daDanhGiaHet ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?>
                                                </button>
                                            </form>
                                        </details>
                                    <?php endif; ?>

                                    <?php if (!$khoaNhanHang): ?>
                                        <details class="tb-action-box" id="panel-don-<?= $maDH ?>" <?= $moPanel ? 'open' : '' ?>>
                                            <summary>↩ Yêu cầu trả hàng / đổi hàng</summary>
                                            <form method="post" class="tb-panel-inner">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                                <input type="hidden" name="ma_don_hang" value="<?= $maDH ?>">
                                                <div class="tb-field">
                                                    <span class="tb-field-label">Loại yêu cầu</span>
                                                    <div class="tb-radio-row">
                                                        <label><input type="radio" name="loai_yeu_cau" value="tra hang" checked> Trả hàng</label>
                                                        <label><input type="radio" name="loai_yeu_cau" value="doi hang"> Đổi hàng</label>
                                                    </div>
                                                </div>
                                                <?php if (!empty($don['sanPham'])): ?>
                                                    <div class="tb-field">
                                                        <span class="tb-field-label">Chọn sách &amp; số lượng</span>
                                                        <div class="tb-return-books">
                                                            <?php foreach ($don['sanPham'] as $sp):
                                                                $maSachSp = (int)$sp['MaSach'];
                                                                $slMua    = (int)$sp['SoLuong'];
                                                            ?>
                                                                <div class="tb-return-book-row">
                                                                    <label><input type="checkbox" name="chon_sach[]" value="<?= $maSachSp ?>" checked><span><?= e($sp['TenSach']) ?> (đã mua <?= $slMua ?>)</span></label>
                                                                    <div>SL: <input type="number" class="tb-qty-input" name="so_luong[<?= $maSachSp ?>]" value="<?= $slMua ?>" min="1" max="<?= $slMua ?>"></div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="tb-field">
                                                    <label for="dh-ly-do-<?= $maDH ?>">Lý do trả / đổi hàng <span style="color:var(--red)">*</span></label>
                                                    <textarea class="tb-textarea" id="dh-ly-do-<?= $maDH ?>" name="ly_do" rows="3" maxlength="1000" required placeholder="Nhập lý do trả hoặc đổi hàng..."></textarea>
                                                </div>
                                                <button type="submit" name="hanh_dong" value="gui_doi_tra" class="tb-btn-return">Gửi yêu cầu trả / đổi hàng</button>
                                            </form>
                                        </details>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
document.querySelectorAll('.tb-stars input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        var wrap = radio.closest('.tb-stars-wrap');
        var hint = wrap ? wrap.querySelector('.tb-star-hint') : null;
        if (hint) hint.textContent = radio.value + ' / 5 sao';
    });
});
<?php if ($danhGiaDon > 0): ?>
(function () {
    var el = document.getElementById('danh-gia-don-<?= (int)$danhGiaDon ?>');
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
})();
<?php endif; ?>
</script>

<?php include __DIR__ . "/../layout/footer.php"; ?>
