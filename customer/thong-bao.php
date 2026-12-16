<?php
// Trang thông báo khách hàng: mã giảm giá do admin đăng, trạng thái đơn hàng,
// xác nhận đã nhận hàng / gửi yêu cầu đổi-trả cho đơn đang giao, và đánh giá sao + bình luận sau khi nhận hàng.
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";
require_once __DIR__ . "/../controllers/CtrlThongBao.php";
require_once __DIR__ . "/../controllers/CtrlDatHang.php";

$daDangNhap  = !empty($_SESSION['user_id']);
$vaiTro      = $_SESSION['role'] ?? '';
$laKhachHang = $daDangNhap && $vaiTro === ROLE_CUSTOMER;
$maKhachHang = $laKhachHang ? (int)$_SESSION['user_id'] : null;

$ctrlTB = new CtrlThongBao($conn);

$tabHopLe = ['tat_ca', 'chua_doc', 'khuyen_mai', 'cho', 'xac_nhan', 'dang_giao', 'thanh_cong', 'that_bai'];
$tabReq   = is_string($_REQUEST['tab'] ?? null) ? $_REQUEST['tab'] : 'tat_ca';
$tab      = in_array($tabReq, $tabHopLe, true) ? $tabReq : 'tat_ca';

$donMo      = max(0, (int)($_GET['don'] ?? 0));
$danhGiaDon = max(0, (int)($_GET['danh_gia_don'] ?? 0));

/* XỬ LÝ CÁC FORM POST (POST -> Redirect -> GET) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong  = $_POST['hanh_dong'] ?? '';
    $maDonPost = max(0, (int)($_POST['ma_don_hang'] ?? 0));
    $queryThem = $tab !== 'tat_ca' ? 'tab=' . urlencode($tab) : '';

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, vui lòng thử lại.');
    } elseif ($hanhDong === 'doc_tat_ca') {
        $so = $ctrlTB->danhDauTatCaDaDoc($maKhachHang);
        datThongBao('ok', $so > 0 ? "Đã đánh dấu $so thông báo là đã đọc." : 'Tất cả thông báo đều đã được đọc.');
    } elseif ($hanhDong === 'doc_mot') {
        $id = is_string($_POST['id'] ?? null) ? trim($_POST['id']) : '';
        if ($id !== '' && $ctrlTB->danhDauDaDoc($maKhachHang, $id)) {
            datThongBao('ok', 'Đã đánh dấu thông báo là đã đọc.');
        }
    } elseif ($hanhDong === 'xac_nhan_nhan_hang') {
        if (!$laKhachHang) {
            datThongBao('loi', 'Bạn cần đăng nhập tài khoản khách hàng để thực hiện thao tác này.');
        } else {
            [$ok, $msg] = $ctrlTB->xacNhanDaNhanHang($maKhachHang, $maDonPost);
            datThongBao($ok ? 'ok' : 'loi', $msg);
            if ($ok) {
                $ctrlTB->danhDauDaDoc($maKhachHang, 'dh_' . $maDonPost . '_dang_giao');
                chuyenHuong(BASE_URL . 'customer/thong-bao.php?tab=thanh_cong&danh_gia_don=' . $maDonPost);
            }
            $queryThem = ($queryThem ? $queryThem . '&' : '') . 'don=' . $maDonPost;
        }
    } elseif ($hanhDong === 'huy_don') {
        if (!$laKhachHang) {
            datThongBao('loi', 'Bạn cần đăng nhập tài khoản khách hàng để hủy đơn.');
        } else {
            $lyDoHuy = is_string($_POST['ly_do_huy'] ?? null) ? $_POST['ly_do_huy'] : '';
            $ctrlDH  = new CtrlDatHang($conn);
            [$ok, $msg] = $ctrlDH->huyDon($maKhachHang, $maDonPost, $lyDoHuy);
            datThongBao($ok ? 'ok' : 'loi', $msg);
        }
    } elseif ($hanhDong === 'gui_doi_tra') {
        if (!$laKhachHang) {
            datThongBao('loi', 'Bạn cần đăng nhập tài khoản khách hàng để thực hiện thao tác này.');
        } else {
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
        }
    } elseif ($hanhDong === 'gui_danh_gia') {
        if (!$laKhachHang) {
            datThongBao('loi', 'Bạn cần đăng nhập tài khoản khách hàng để gửi đánh giá.');
        } else {
            $danhGiaRaw = is_array($_POST['danh_gia'] ?? null) ? $_POST['danh_gia'] : [];
            [$ok, $msg] = $ctrlTB->luuDanhGiaDonHang($maKhachHang, $maDonPost, $danhGiaRaw);
            datThongBao($ok ? 'ok' : 'loi', $msg);
            $queryThem = ($queryThem ? $queryThem . '&' : '') . 'danh_gia_don=' . $maDonPost;
        }
    }
    quayLai($queryThem);
}

$tatCaThongBao = $ctrlTB->layTatCaThongBao($maKhachHang);
$demNhom       = $ctrlTB->demTheoNhom($tatCaThongBao);

$dsHienThi = array_values(array_filter($tatCaThongBao, function ($item) use ($tab) {
    if ($tab === 'tat_ca') {
        return true;
    }
    if ($tab === 'chua_doc') {
        return !$item['daDoc'];
    }
    return $item['nhom'] === $tab;
}));

$tabs = [
    ['tat_ca',     'Tất cả',             $demNhom['tat_ca']],
    ['chua_doc',   'Chưa đọc',           $demNhom['chua_doc']],
    ['khuyen_mai', 'Mã giảm giá',        $demNhom['khuyen_mai']],
];
if ($laKhachHang) {
    $tabs[] = ['cho',        'Chờ xác nhận',        $demNhom['cho']];
    $tabs[] = ['xac_nhan',   'Đã xác nhận',         $demNhom['xac_nhan']];
    $tabs[] = ['dang_giao',  'Đang giao',           $demNhom['dang_giao']];
    $tabs[] = ['thanh_cong', 'Giao thành công',     $demNhom['thanh_cong']];
    $tabs[] = ['that_bai',   'Thất bại / Đã hủy',   $demNhom['that_bai']];
}

$tbFlash    = layThongBao();
$breadcrumb = [['Trang chủ', 'trangchu.php'], ['Thông báo', null]];
include __DIR__ . "/../layout/header.php";
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-bao.css">

<div class="layout">
    <?php include __DIR__ . "/../layout/sidebar.php"; ?>

    <main class="main">
        <?php include __DIR__ . "/../layout/breadcrumb.php"; ?>

        <div class="tb-page">
            <section class="tb-banner">
                <div>
                    <span>NHÀ SÁCH TRỰC TUYẾN</span>
                    <h1>Thông báo của bạn</h1>
                    <p>Cập nhật mã giảm giá mới nhất từ cửa hàng và tình trạng các đơn hàng của bạn.</p>
                </div>
                <div class="tb-banner-icon" aria-hidden="true">🔔</div>
            </section>

            <?php if ($tbFlash): ?>
                <div class="tb-flash <?= e($tbFlash[0]) ?>" role="alert"><?= e($tbFlash[1]) ?></div>
            <?php endif; ?>

            <?php if (!$daDangNhap): ?>
                <div class="tb-login-note">
                    <span>Bạn đang xem các thông báo <strong>mã giảm giá</strong> công khai. Hãy đăng nhập tài khoản khách hàng để xem thông báo về trạng thái đơn hàng của bạn.</span>
                    <div class="tb-login-actions">
                        <a class="tb-btn-sm" href="<?= BASE_URL ?>both/login.php">Đăng nhập</a>
                        <a class="tb-btn-sm outline" href="<?= BASE_URL ?>both/signup.php">Đăng ký</a>
                    </div>
                </div>
            <?php elseif (!$laKhachHang): ?>
                <div class="tb-login-note">
                    <span>Thông báo đơn hàng chỉ áp dụng cho tài khoản khách hàng. Bạn đang xem các mã giảm giá hiện có hiệu lực.</span>
                </div>
            <?php endif; ?>

            <div class="tb-toolbar">
                <div class="tb-summary">
                    Có <strong><?= (int)$demNhom['tat_ca'] ?></strong> thông báo
                    (<strong><?= (int)$demNhom['chua_doc'] ?></strong> chưa đọc).
                </div>
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <button type="submit" name="hanh_dong" value="doc_tat_ca" class="tb-mark-all"
                            <?= $demNhom['chua_doc'] === 0 ? 'disabled' : '' ?>>
                        ✓ Đánh dấu tất cả đã đọc
                    </button>
                </form>
            </div>

            <nav class="tb-tabs" aria-label="Lọc thông báo">
                <?php foreach ($tabs as [$khoa, $nhan, $so]): ?>
                    <a class="tb-tab<?= $tab === $khoa ? ' active' : '' ?>"
                       href="<?= BASE_URL ?>customer/thong-bao.php<?= $khoa === 'tat_ca' ? '' : '?tab=' . e($khoa) ?>">
                        <span><?= e($nhan) ?></span>
                        <span class="tb-tab-count"><?= (int)$so ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if (!$dsHienThi): ?>
                <div class="tb-empty">
                    <span>📭</span>
                    <h2>Chưa có thông báo nào</h2>
                    <p>Hiện chưa có thông báo phù hợp với mục bạn đang xem.</p>
                    <a class="tb-btn-sm" href="<?= BASE_URL ?>trangchu.php">Khám phá sách ngay</a>
                </div>
            <?php else: ?>
                <div class="tb-list">
                    <?php foreach ($dsHienThi as $item):
                        $chuaDoc = !$item['daDoc'];
                    ?>
                        <?php if ($item['loai'] === 'khuyen_mai'):
                            $km = $item['duLieu'];
                            $mucGiam = $km['LoaiGiam'] === 'phan tram'
                                ? rtrim(rtrim(number_format((float)$km['GiaTriGiam'], 2, ',', '.'), '0'), ',') . '%'
                                : dinhDangTien($km['GiaTriGiam']);
                            $conLai = max(0, (int)$km['SoLuong'] - (int)$km['DaDung']);
                            $linkMua = !empty($km['MaDanhMuc'])
                                ? BASE_URL . 'customer/tim-kiem.php?the_loai=' . (int)$km['MaDanhMuc']
                                : BASE_URL . 'trangchu.php';
                        ?>
                            <article class="tb-card <?= $chuaDoc ? 'chua-doc' : 'da-doc' ?>">
                                <div class="tb-icon km" aria-hidden="true">🏷️</div>
                                <div class="tb-body">
                                    <div class="tb-head">
                                        <div class="tb-title-wrap">
                                            <span class="tb-tag km">Mã giảm giá</span>
                                            <?php if ($chuaDoc): ?><span class="tb-new-dot">Mới</span><?php endif; ?>
                                        </div>
                                        <span class="tb-time">Áp dụng từ <?= e(date('d/m/Y H:i', strtotime($km['NgayBatDau']))) ?></span>
                                    </div>

                                    <h2>Ưu đãi giảm <?= e($mucGiam) ?> cho đơn hàng của bạn</h2>
                                    <p class="tb-desc">
                                        Quản trị viên vừa phát hành mã giảm giá <strong><?= e($km['MaCode']) ?></strong>
                                        giảm <strong><?= e($mucGiam) ?></strong>
                                        <?= !empty($km['TenDanhMuc']) ? 'cho thể loại <strong>' . e($km['TenDanhMuc']) . '</strong>' : 'áp dụng <strong>toàn sàn</strong>' ?>.
                                    </p>

                                    <div class="tb-promo-box">
                                        <div class="tb-promo-meta">
                                            <span>Đơn tối thiểu: <strong><?= (float)$km['DonToiThieu'] > 0 ? e(dinhDangTien($km['DonToiThieu'])) : '0 đ' ?></strong></span>
                                            <span>Còn lại: <strong><?= (int)$conLai ?> lượt</strong></span>
                                            <span>Hết hạn: <strong><?= e(date('d/m/Y H:i', strtotime($km['NgayKetThuc']))) ?></strong></span>
                                        </div>
                                        <div class="tb-code-wrap">
                                            <span class="tb-code"><?= e($km['MaCode']) ?></span>
                                            <button type="button" class="tb-copy-btn" data-code="<?= e($km['MaCode']) ?>">Sao chép</button>
                                        </div>
                                    </div>

                                    <div class="tb-foot">
                                        <a class="tb-link" href="<?= e($linkMua) ?>">Dùng mã mua sách ngay →</a>
                                        <?php if ($chuaDoc): ?>
                                            <form method="post">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                                <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                                                <button type="submit" name="hanh_dong" value="doc_mot" class="tb-read-btn">Đánh dấu đã đọc</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>

                        <?php else:
                            $don    = $item['duLieu'];
                            $meta   = $item['meta'];
                            $maDH   = (int)$don['MaDonHang'];
                            $ptTT   = CtrlThongBao::PHUONG_THUC_TT[$don['PhuongThucThanhToan']] ?? $don['PhuongThucThanhToan'];
                            $ttTT   = CtrlThongBao::TRANG_THAI_TT[$don['TrangThaiThanhToan']] ?? $don['TrangThaiThanhToan'];
                            $doiTra = $don['doiTra'] ?? null;
                            $khoaNhanHang = $doiTra && in_array($doiTra['TrangThai'], ['cho duyet', 'chap nhan', 'hoan tat'], true);
                            $laDangGiao   = $don['TrangThai'] === 'dang giao';
                            $laHoanThanh  = $don['TrangThai'] === 'hoan thanh';
                            $coTheHuy     = in_array($don['TrangThai'], ['cho xac nhan', 'da xac nhan'], true);
                            $coTheBamDon  = $laDangGiao && !$khoaNhanHang;
                            $coTheDoiTraSauNhan = $laHoanThanh && !$khoaNhanHang;
                            $moPanelDon   = ($laDangGiao || $laHoanThanh) && ($donMo === $maDH);
                            $moPanelDG    = $laHoanThanh && ($danhGiaDon === $maDH);
                        ?>
                            <article class="tb-card <?= $chuaDoc ? 'chua-doc' : 'da-doc' ?><?= $coTheBamDon ? ' clickable' : '' ?>"
                                     <?= $coTheBamDon ? 'data-toggle-panel="panel-don-' . $maDH . '"' : '' ?>>
                                <div class="tb-icon <?= e($meta['lop']) ?>" aria-hidden="true"><?= $meta['icon'] ?></div>
                                <div class="tb-body">
                                    <div class="tb-head">
                                        <div class="tb-title-wrap">
                                            <span class="tb-tag <?= e($meta['lop']) ?>"><?= e($meta['nhan']) ?></span>
                                            <?php if ($chuaDoc): ?><span class="tb-new-dot">Mới</span><?php endif; ?>
                                        </div>
                                        <span class="tb-time">Đặt lúc <?= e(date('d/m/Y H:i', strtotime($don['NgayDat']))) ?></span>
                                    </div>

                                    <h2><?= e($meta['tieuDe']) ?> · #<?= $maDH ?></h2>
                                    <p class="tb-desc"><?= e(sprintf($meta['moTa'], $maDH)) ?></p>

                                    <div class="tb-order-meta">
                                        <span>Người nhận: <strong><?= e($don['TenNguoiNhan']) ?></strong> (<?= e($don['SoDienThoaiNhan']) ?>)</span>
                                        <span>Địa chỉ: <strong><?= e($don['DiaChiGiao']) ?></strong></span>
                                        <span>Thanh toán: <strong><?= e($ptTT) ?></strong> · <strong><?= e($ttTT) ?></strong></span>
                                        <span>Tổng thanh toán: <strong class="tb-order-price"><?= e(dinhDangTien($don['TongThanhToan'])) ?></strong></span>
                                        <?php if ((float)$don['TienGiam'] > 0): ?>
                                            <span>Đã giảm: <strong><?= e(dinhDangTien($don['TienGiam'])) ?></strong><?= !empty($don['MaCodeGiamGia']) ? ' (' . e($don['MaCodeGiamGia']) . ')' : '' ?></span>
                                        <?php endif; ?>
                                        <?php if (trim((string)$don['GhiChu']) !== ''): ?>
                                            <span>Ghi chú: <strong><?= e($don['GhiChu']) ?></strong></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($don['sanPham'])): ?>
                                        <details class="tb-order-items">
                                            <summary>Xem sách trong đơn (<?= count($don['sanPham']) ?> đầu sách)</summary>
                                            <ul>
                                                <?php foreach ($don['sanPham'] as $sp): ?>
                                                    <li>
                                                        <a class="tb-link" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=<?= (int)$sp['MaSach'] ?>"><?= e($sp['TenSach']) ?></a>
                                                        × <?= (int)$sp['SoLuong'] ?> — <?= e(dinhDangTien($sp['ThanhTien'])) ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </details>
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
                                            <p><strong>Lý do của bạn:</strong> <?= e($doiTra['LyDo']) ?></p>
                                            <?php if (trim((string)$doiTra['GhiChuXuLy']) !== ''): ?>
                                                <p><strong>Phản hồi của nhân viên:</strong> <?= e($doiTra['GhiChuXuLy']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($coTheHuy): ?>
                                        <details class="tb-action-box">
                                            <summary>Hủy đơn hàng (khi chưa chuyển sang Đang giao)</summary>
                                            <form method="post" class="tb-panel-inner" onsubmit="return confirm('Xác nhận hủy đơn hàng #<?= $maDH ?>?');">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                                <input type="hidden" name="ma_don_hang" value="<?= $maDH ?>">
                                                <div class="tb-field">
                                                    <label for="ly-do-huy-<?= $maDH ?>">Lý do hủy đơn (tùy chọn)</label>
                                                    <input type="text" id="ly-do-huy-<?= $maDH ?>" name="ly_do_huy" maxlength="300"
                                                           class="tb-textarea" placeholder="Ví dụ: Đổi ý, đặt nhầm sách, muốn đổi địa chỉ...">
                                                </div>
                                                <button type="submit" name="hanh_dong" value="huy_don" class="tb-btn-return">Hủy đơn hàng</button>
                                            </form>
                                        </details>
                                    <?php endif; ?>

                                    <?php if ($coTheBamDon): ?>
                                        <details class="tb-action-box" id="panel-don-<?= $maDH ?>" <?= $moPanelDon ? 'open' : '' ?>>
                                            <summary>Bấm để xác nhận đã nhận được hàng hoặc gửi yêu cầu trả hàng</summary>
                                            <div class="tb-panel-inner">
                                                <div class="tb-mode-switch" role="tablist" aria-label="Chọn thao tác đơn hàng #<?= $maDH ?>">
                                                    <button type="button" class="tb-mode-btn active" data-mode-target="nhan-<?= $maDH ?>" data-mode-group="don-<?= $maDH ?>">
                                                        ✔ Đã nhận được hàng
                                                    </button>
                                                    <button type="button" class="tb-mode-btn return" data-mode-target="tra-<?= $maDH ?>" data-mode-group="don-<?= $maDH ?>">
                                                        ↩ Trả hàng / Đổi hàng
                                                    </button>
                                                </div>

                                                <!-- Form xác nhận đã nhận được hàng -->
                                                <form method="post" class="tb-subform" id="nhan-<?= $maDH ?>" data-group="don-<?= $maDH ?>">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                                    <input type="hidden" name="ma_don_hang" value="<?= $maDH ?>">
                                                    <p>
                                                        Xác nhận bạn đã nhận đủ sách của đơn <strong>#<?= $maDH ?></strong>?
                                                        Đơn hàng sẽ chuyển sang trạng thái <strong>Giao thành công</strong> và mở ngay form để bạn đánh giá sao &amp; bình luận cho từng cuốn sách.
                                                    </p>
                                                    <button type="submit" name="hanh_dong" value="xac_nhan_nhan_hang" class="tb-btn-confirm">
                                                        ✔ Xác nhận đã nhận được hàng
                                                    </button>
                                                </form>

                                                <!-- Form yêu cầu trả hàng / đổi hàng -->
                                                <form method="post" class="tb-subform" id="tra-<?= $maDH ?>" data-group="don-<?= $maDH ?>" hidden>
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
                                                            <span class="tb-field-label">Chọn sách &amp; số lượng cần trả / đổi</span>
                                                            <div class="tb-return-books">
                                                                <?php foreach ($don['sanPham'] as $sp):
                                                                    $maSachSp = (int)$sp['MaSach'];
                                                                    $slMua    = (int)$sp['SoLuong'];
                                                                ?>
                                                                    <div class="tb-return-book-row">
                                                                        <label>
                                                                            <input type="checkbox" name="chon_sach[]" value="<?= $maSachSp ?>" checked>
                                                                            <span><?= e($sp['TenSach']) ?> (đã mua <?= $slMua ?>)</span>
                                                                        </label>
                                                                        <div>
                                                                            SL:
                                                                            <input type="number" class="tb-qty-input"
                                                                                   name="so_luong[<?= $maSachSp ?>]"
                                                                                   value="<?= $slMua ?>" min="1" max="<?= $slMua ?>"
                                                                                   aria-label="Số lượng trả cho <?= e($sp['TenSach']) ?>">
                                                                        </div>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>

                                                    <div class="tb-field">
                                                        <label for="ly-do-<?= $maDH ?>">Lý do trả / đổi hàng <span style="color:var(--red)">*</span></label>
                                                        <textarea class="tb-textarea" id="ly-do-<?= $maDH ?>" name="ly_do" rows="3" maxlength="1000" required
                                                                  placeholder="Ví dụ: Sách bị rách bìa, giao nhầm tựa sách, thiếu trang..."></textarea>
                                                    </div>

                                                    <button type="submit" name="hanh_dong" value="gui_doi_tra" class="tb-btn-return">
                                                        Gửi yêu cầu đổi / trả hàng
                                                    </button>
                                                </form>
                                            </div>
                                        </details>
                                    <?php endif; ?>

                                    <?php if ($laHoanThanh && !empty($don['sanPham'])):
                                        $daDanhGiaHet = true;
                                        foreach ($don['sanPham'] as $spCheck) {
                                            if (empty($spCheck['danhGia'])) {
                                                $daDanhGiaHet = false;
                                                break;
                                            }
                                        }
                                    ?>
                                        <details class="tb-review-panel" id="danh-gia-don-<?= $maDH ?>" <?= $moPanelDG ? 'open' : '' ?>>
                                            <summary>
                                                <?= $daDanhGiaHet ? 'Đánh giá sản phẩm' : '★ Thêm đánh giá sao & bình luận cho đơn hàng này' ?>
                                            </summary>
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
                                                            <?php if ($dgCu): ?>
                                                                <span class="tb-reviewed-badge">Đã đánh giá ★ <?= $saoCu ?>/5</span>
                                                            <?php endif; ?>
                                                        </div>

                                                        <div class="tb-stars-wrap">
                                                            <div class="tb-stars" role="radiogroup" aria-label="Đánh giá sao cho <?= e($sp['TenSach']) ?>">
                                                                <?php for ($sao = 5; $sao >= 1; $sao--):
                                                                    $inputId = "sao-{$maDH}-{$maSachSp}-{$sao}";
                                                                ?>
                                                                    <input type="radio" id="<?= $inputId ?>"
                                                                           name="danh_gia[<?= $maSachSp ?>][so_sao]"
                                                                           value="<?= $sao ?>" <?= $saoCu === $sao ? 'checked' : '' ?>>
                                                                    <label for="<?= $inputId ?>" title="<?= $sao ?> sao">★</label>
                                                                <?php endfor; ?>
                                                            </div>
                                                            <span class="tb-star-hint"><?= $saoCu > 0 ? $saoCu . ' / 5 sao' : 'Chọn số sao (1–5)' ?></span>
                                                        </div>

                                                        <textarea class="tb-textarea"
                                                                  name="danh_gia[<?= $maSachSp ?>][noi_dung]"
                                                                  rows="2" maxlength="1000"
                                                                  placeholder="Chia sẻ cảm nhận của bạn về cuốn sách này..."><?= e($ndCu) ?></textarea>
                                                    </div>
                                                <?php endforeach; ?>

                                                <button type="submit" name="hanh_dong" value="gui_danh_gia" class="tb-btn-confirm">
                                                    ★ <?= $daDanhGiaHet ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?>
                                                </button>
                                            </form>
                                        </details>
                                    <?php endif; ?>

                                    <?php if ($coTheDoiTraSauNhan): ?>
                                        <details class="tb-action-box" id="panel-don-<?= $maDH ?>" <?= $moPanelDon ? 'open' : '' ?>>
                                            <summary>↩ Yêu cầu trả hàng / đổi hàng (có lý do)</summary>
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
                                                        <span class="tb-field-label">Chọn sách &amp; số lượng cần trả / đổi</span>
                                                        <div class="tb-return-books">
                                                            <?php foreach ($don['sanPham'] as $sp):
                                                                $maSachSp = (int)$sp['MaSach'];
                                                                $slMua    = (int)$sp['SoLuong'];
                                                            ?>
                                                                <div class="tb-return-book-row">
                                                                    <label>
                                                                        <input type="checkbox" name="chon_sach[]" value="<?= $maSachSp ?>" checked>
                                                                        <span><?= e($sp['TenSach']) ?> (đã mua <?= $slMua ?>)</span>
                                                                    </label>
                                                                    <div>
                                                                        SL:
                                                                        <input type="number" class="tb-qty-input"
                                                                               name="so_luong[<?= $maSachSp ?>]"
                                                                               value="<?= $slMua ?>" min="1" max="<?= $slMua ?>">
                                                                    </div>
                                                                  </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>

                                                <div class="tb-field">
                                                    <label for="ly-do-sau-<?= $maDH ?>">Lý do trả / đổi hàng <span style="color:var(--red)">*</span></label>
                                                    <textarea class="tb-textarea" id="ly-do-sau-<?= $maDH ?>" name="ly_do" rows="3" maxlength="1000" required
                                                              placeholder="Nhập rõ lý do bạn muốn trả hoặc đổi hàng..."></textarea>
                                                </div>

                                                <button type="submit" name="hanh_dong" value="gui_doi_tra" class="tb-btn-return">
                                                    Gửi yêu cầu trả / đổi hàng
                                                </button>
                                            </form>
                                        </details>
                                    <?php endif; ?>

                                    <div class="tb-foot">
                                        <a class="tb-link" href="<?= BASE_URL ?>trangchu.php">Tiếp tục mua sách</a>
                                        <?php if ($chuaDoc): ?>
                                            <form method="post">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                                <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                                                <button type="submit" name="hanh_dong" value="doc_mot" class="tb-read-btn">Đánh dấu đã đọc</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
// Sao chép mã giảm giá
document.querySelectorAll('.tb-copy-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var code = btn.getAttribute('data-code') || '';
        if (!code) return;
        var done = function () {
            var old = btn.textContent;
            btn.textContent = 'Đã sao chép';
            setTimeout(function () { btn.textContent = old; }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done).catch(function () {});
        } else {
            var tmp = document.createElement('textarea');
            tmp.value = code;
            document.body.appendChild(tmp);
            tmp.select();
            try { document.execCommand('copy'); done(); } catch (e) {}
                document.body.removeChild(tmp);
        }
    });
});

// Bấm vào thẻ đơn đang giao để mở/đóng form xác nhận nhận hàng / trả hàng
document.querySelectorAll('.tb-card.clickable[data-toggle-panel]').forEach(function (card) {
    card.addEventListener('click', function (e) {
        if (e.target.closest('a, button, input, textarea, select, label, summary, details, form')) {
            return;
        }
        var panel = document.getElementById(card.getAttribute('data-toggle-panel'));
        if (panel) {
            panel.open = !panel.open;
        }
    });
});

// Chuyển qua lại giữa "Đã nhận được hàng" và "Trả hàng / Đổi hàng"
document.querySelectorAll('.tb-mode-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var group = btn.getAttribute('data-mode-group');
        var targetId = btn.getAttribute('data-mode-target');
        document.querySelectorAll('.tb-mode-btn[data-mode-group="' + group + '"]').forEach(function (b) {
            b.classList.toggle('active', b === btn);
        });
        document.querySelectorAll('.tb-subform[data-group="' + group + '"]').forEach(function (f) {
            f.hidden = (f.id !== targetId);
        });
    });
});

// Cập nhật chữ hiển thị số sao khi chọn
document.querySelectorAll('.tb-stars input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
        var wrap = radio.closest('.tb-stars-wrap');
        var hint = wrap ? wrap.querySelector('.tb-star-hint') : null;
        if (hint) {
            hint.textContent = radio.value + ' / 5 sao';
        }
    });
});

// Cuộn tới form đánh giá khi vừa xác nhận nhận hàng xong
<?php if ($danhGiaDon > 0): ?>
(function () {
    var el = document.getElementById('danh-gia-don-<?= (int)$danhGiaDon ?>');
    if (el) {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
})();
<?php endif; ?>
</script>

<?php include __DIR__ . "/../layout/footer.php"; ?>
