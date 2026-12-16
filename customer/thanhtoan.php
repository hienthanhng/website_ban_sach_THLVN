<?php
// Trang đặt hàng (lớp biên UIDatHang trong báo cáo): xacNhanDiaChi, [Thêm] nhập ghi chú đơn hàng, chonHinhThucThanhToan, xacNhanDatHang.
// Xử lý lưu đơn: controllers/CtrlDatHang.php -> datHang(). Nhận từ trang chi tiết sách: id (mã sách) và so_luong.
require_once __DIR__ . "/../both/auth_check.php";
require_once __DIR__ . "/../functions.php";
require_once __DIR__ . "/../controllers/CtrlDatHang.php";
requireRole(ROLE_CUSTOMER);   // chưa đăng nhập -> chuyển sang trang đăng nhập

$tuGio   = !empty($_REQUEST['tu_gio']);            // true: thanh toán cả giỏ hàng; false: mua ngay 1 cuốn
$maSach  = (int)($_REQUEST['id'] ?? 0);
$soLuongYeuCau = max(1, (int)($_REQUEST['so_luong'] ?? 1));
$ctrlDatHang = new CtrlDatHang($conn);

/* ĐƠN VỪA ĐẶT XONG (sau khi xacNhanDatHang chuyển về ?da_dat=mã đơn): chỉ hiện đơn của đúng khách này */
$donVuaDat = null;
if (isset($_GET['da_dat'])) {
    $donVuaDat = $ctrlDatHang->donHangModel->layDonCuaKhach((int)$_GET['da_dat'], (int)$_SESSION['user_id']);
}

/* LẤY DANH SÁCH SÁCH CẦN THANH TOÁN -> $items (mỗi phần tử có thêm khóa SL = số lượng mua) */
$items = [];
$sqlSach = "SELECT MaSach, TenSach, TacGia, GiaBan, AnhBia, SoLuongTon, MaDanhMuc
            FROM Sach
            WHERE MaSach IN (%s) AND TrangThai = 'dang ban' AND TrangThaiDuyet = 'da duyet'";

if ($tuGio) {
    // Ghi chú đơn hàng gửi từ trang giỏ hàng -> nhớ trong session
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ghi_chu']) && !isset($_POST['xac_nhan'])) {
        $_SESSION['ghi_chu_don'] = mb_substr(trim($_POST['ghi_chu']), 0, 500);
    }
    $gio = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
    if ($gio) {
        $in = implode(',', array_map('intval', array_keys($gio)));
        $kq = $conn->query(sprintf($sqlSach, $in));
        $map = [];
        while ($r = $kq->fetch_assoc()) { $map[(int)$r['MaSach']] = $r; }
        foreach ($gio as $ma => $sl) {
            $ma = (int)$ma;
            if (isset($map[$ma]) && (int)$map[$ma]['SoLuongTon'] > 0) {
                $map[$ma]['SL'] = max(1, min((int)$sl, (int)$map[$ma]['SoLuongTon']));
                $items[] = $map[$ma];
            }
        }
    }
} elseif ($maSach > 0) {
    $kq = $conn->query(sprintf($sqlSach, $maSach));
    $r = $kq->fetch_assoc();
    if ($r && (int)$r['SoLuongTon'] <= 0) {
        datThongBao('loi', 'Sách đã hết hàng, không thể mua.');
        header("Location: " . BASE_URL . "customer/chi-tiet-sach.php?id=" . $maSach);
        exit();
    }
    if ($r) {
        $r['SL'] = min($soLuongYeuCau, (int)$r['SoLuongTon']);
        $items[] = $r;
    }
}

$tong = 0;
foreach ($items as $it) { $tong += (float)$it['GiaBan'] * $it['SL']; }
$ghiChuDon = $tuGio ? ($_SESSION['ghi_chu_don'] ?? '') : '';   // ghi chú nháp từ trang giỏ hàng (nếu có)
$queryQuayLai = $tuGio ? 'tu_gio=1' : 'id=' . $maSach . '&so_luong=' . ($items[0]['SL'] ?? 1);

/* THÔNG TIN NHẬN HÀNG MẶC ĐỊNH (từ hồ sơ khách hàng) */
$kh = ['HoTen' => '', 'SoDienThoai' => '', 'DiaChi' => ''];
$stmt = $conn->prepare("SELECT HoTen, SoDienThoai, DiaChi FROM KhachHang WHERE MaKhachHang = ?");
$maKH = (int)$_SESSION['user_id'];
$stmt->bind_param("i", $maKH);
$stmt->execute();
$kh = $stmt->get_result()->fetch_assoc() ?: $kh;
$stmt->close();

/* XÁC NHẬN ĐẶT HÀNG & MÃ GIẢM GIÁ (UIDatHang::xacNhanDatHang -> CtrlDatHang::datHang / apDungMaGiamGia) */
$cu = $_SESSION['dat_hang_cu'] ?? [];   // dữ liệu đã nhập lần trước (khi đặt hàng bị lỗi hoặc vừa áp dụng mã), chỉ dùng 1 lần
unset($_SESSION['dat_hang_cu']);

if ($items && $_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['xac_nhan']) || isset($_POST['ap_dung_ma']) || isset($_POST['bo_ma']))) {
    $ten    = trim($_POST['ten'] ?? '');
    $sdt    = trim($_POST['sdt'] ?? '');
    $dc     = trim($_POST['dia_chi'] ?? '');
    $pt     = $_POST['phuong_thuc'] ?? 'cod';
    $loai   = $_POST['pt_khac'] ?? 'chuyen_khoan';
    $ghiChu = is_string($_POST['ghi_chu'] ?? null) ? $_POST['ghi_chu'] : '';
    $maCode = strtoupper(trim((string)($_POST['ma_code'] ?? '')));
    $maPt   = $pt === 'cod' ? 'cod' : ($loai === 'vi_dien_tu' ? 'vi_dien_tu' : 'chuyen_khoan');

    $luuTamForm = function (string $codeLuu) use ($ten, $sdt, $dc, $ghiChu, $pt, $loai) {
        $_SESSION['dat_hang_cu'] = [
            'ten' => $ten, 'sdt' => $sdt, 'dia_chi' => $dc, 'ghi_chu' => $ghiChu,
            'phuong_thuc' => $pt, 'pt_khac' => $loai, 'ma_code' => $codeLuu,
        ];
    };

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
        $luuTamForm($maCode);
    } elseif (isset($_POST['bo_ma'])) {
        unset($_SESSION['ma_giam_gia_checkout']);
        $luuTamForm('');
        datThongBao('ok', 'Đã bỏ mã giảm giá.');
    } elseif (isset($_POST['ap_dung_ma'])) {
        $kqMa = $ctrlDatHang->apDungMaGiamGia($maCode, $items);
        if ($kqMa['ok']) {
            $_SESSION['ma_giam_gia_checkout'] = $kqMa['maCode'];
            $luuTamForm($kqMa['maCode']);
            datThongBao('ok', 'Đã áp dụng mã "' . $kqMa['maCode'] . '" (-' . dinhDangTien($kqMa['tienGiam']) . ').');
        } else {
            unset($_SESSION['ma_giam_gia_checkout']);
            $luuTamForm($maCode);
            datThongBao('loi', $kqMa['loi']);
        }
    } elseif ($ctrlDatHang->datHang($maKH, ['ten' => $ten, 'sdt' => $sdt, 'diaChi' => $dc, 'phuongThuc' => $maPt, 'ghiChu' => $ghiChu, 'maCode' => $maCode], $items)) {
        if ($tuGio) {   // đã đặt xong thì bỏ các sách này khỏi giỏ và quên ghi chú nháp
            foreach ($items as $it) { unset($_SESSION['cart'][(int)$it['MaSach']]); }
            unset($_SESSION['ghi_chu_don']);
            luuGioHangVaoCSDL($conn, $maKH);
        }
        unset($_SESSION['ma_giam_gia_checkout']);
        header("Location: " . BASE_URL . "customer/thanhtoan.php?da_dat=" . $ctrlDatHang->maDonHang);
        exit();
    } else {
        datThongBao('loi', implode(' ', $ctrlDatHang->loi));
        $luuTamForm($maCode);
    }
    quayLai($queryQuayLai);
}

$maCodeHienTai = $cu['ma_code'] ?? ($_SESSION['ma_giam_gia_checkout'] ?? '');
$maApDung = null;
$tienGiam = 0.0;
if ($items && $maCodeHienTai !== '') {
    $kqPreview = $ctrlDatHang->apDungMaGiamGia($maCodeHienTai, $items);
    if ($kqPreview['ok']) {
        $maApDung = $kqPreview;
        $tienGiam = (float)$kqPreview['tienGiam'];
    } else {
        unset($_SESSION['ma_giam_gia_checkout']);
    }
}
$tongThanhToan = max(0.0, $tong - $tienGiam);
$dsMaKhaDung   = $items ? $ctrlDatHang->layMaGiamGiaKhaDung() : [];

$tb = layThongBao();
$ptCu = $cu['phuong_thuc'] ?? 'cod';

if ($donVuaDat) {
    $breadcrumb = [['Trang chủ', 'trangchu.php'], ['Đặt hàng thành công', null]];
} elseif ($tuGio) {
    $breadcrumb = [['Trang chủ', 'trangchu.php'], ['Giỏ hàng', 'customer/gio-hang.php'], ['Thanh toán', null]];
} elseif ($items) {
    $breadcrumb = [
        ['Trang chủ', 'trangchu.php'],
        ['Danh mục', 'customer/danh-muc.php'],
        [$items[0]['TenSach'], 'customer/chi-tiet-sach.php?id=' . $maSach],
        ['Thanh toán', null],
    ];
} else {
    http_response_code(404);
    $breadcrumb = [['Trang chủ', 'trangchu.php'], ['Thanh toán', null]];
}

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thanh-toan.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php include("../layout/breadcrumb.php"); ?>

        <?php if ($tb): ?>
            <div class="tt-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div>
        <?php endif; ?>

        <?php if ($donVuaDat): ?>
            <div class="tt-box tt-done">
                <div class="tt-done-icon" aria-hidden="true">✔</div>
                <h1 class="tt-title">Đặt hàng thành công</h1>
                <p>Mã đơn hàng của bạn: <b>#<?= (int)$donVuaDat['MaDonHang'] ?></b>. Cửa hàng sẽ xác nhận đơn sớm nhất có thể.</p>
                <dl class="tt-done-info">
                    <dt>Người nhận</dt><dd><?= e($donVuaDat['TenNguoiNhan']) ?> · <?= e($donVuaDat['SoDienThoaiNhan']) ?></dd>
                    <dt>Địa chỉ giao</dt><dd><?= e($donVuaDat['DiaChiGiao']) ?></dd>
                    <dt>Tạm tính</dt><dd><?= dinhDangTien($donVuaDat['TongTienHang']) ?></dd>
                    <?php if ((float)$donVuaDat['TienGiam'] > 0): ?>
                        <dt>Giảm giá<?= !empty($donVuaDat['MaCode']) ? ' (' . e($donVuaDat['MaCode']) . ')' : '' ?></dt>
                        <dd>-<?= dinhDangTien($donVuaDat['TienGiam']) ?></dd>
                    <?php endif; ?>
                    <dt>Tổng thanh toán</dt><dd><b><?= dinhDangTien($donVuaDat['TongThanhToan']) ?></b></dd>
                    <?php if ((string)$donVuaDat['GhiChu'] !== ''): ?>
                        <dt>Ghi chú</dt><dd class="tt-done-note"><?= e($donVuaDat['GhiChu']) ?></dd>
                    <?php endif; ?>
                </dl>
                <a class="tt-btn" href="<?= BASE_URL ?>trangchu.php">Tiếp tục mua sách</a>
            </div>
        <?php elseif (!$items): ?>
            <div class="tt-box tt-empty">
                <p><?= $tuGio ? 'Giỏ hàng của bạn đang trống.' : 'Không tìm thấy sách cần mua.' ?></p>
                <a class="tt-btn" href="<?= BASE_URL ?>customer/danh-muc.php">← Về danh mục</a>
            </div>
        <?php else: ?>
            <h1 class="tt-title">Thanh toán</h1>

            <form method="post" class="tt-grid">
                <?= csrfField() ?>
                <?php if ($tuGio): ?>
                    <input type="hidden" name="tu_gio" value="1">
                <?php else: ?>
                    <input type="hidden" name="id" value="<?= $maSach ?>">
                    <input type="hidden" name="so_luong" value="<?= (int)$items[0]['SL'] ?>">
                <?php endif; ?>

                <div class="tt-left">
                    <section class="tt-box">
                        <h2>Thông tin nhận hàng</h2>
                        <label for="ten">Họ tên người nhận</label>
                        <input type="text" id="ten" name="ten" value="<?= e($cu['ten'] ?? $kh['HoTen']) ?>" required>
                        <label for="sdt">Số điện thoại</label>
                        <input type="text" id="sdt" name="sdt" value="<?= e($cu['sdt'] ?? $kh['SoDienThoai']) ?>" required>
                        <label for="dia_chi">Địa chỉ giao hàng</label>
                        <input type="text" id="dia_chi" name="dia_chi" value="<?= e($cu['dia_chi'] ?? $kh['DiaChi']) ?>" required>
                    </section>

                    <section class="tt-box">
                        <h2>Ghi chú đơn hàng</h2>
                        <label for="ghi_chu">Lời nhắn cho cửa hàng</label>
                        <textarea id="ghi_chu" name="ghi_chu" rows="3" maxlength="<?= CtrlDatHang::GHI_CHU_TOI_DA ?>"
                                  placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao, gói quà giúp mình..."><?= e($cu['ghi_chu'] ?? $ghiChuDon) ?></textarea>
                        <div class="tt-dem"><span id="ghiChuDem">0</span>/<?= CtrlDatHang::GHI_CHU_TOI_DA ?> ký tự</div>
                    </section>

                    <section class="tt-box">
                        <h2>Phương thức thanh toán</h2>

                        <label class="tt-radio">
                            <input type="radio" name="phuong_thuc" value="cod"<?= $ptCu === 'khac' ? '' : ' checked' ?>>
                            <span>Thanh toán khi nhận hàng (COD)</span>
                        </label>

                        <label class="tt-radio">
                            <input type="radio" name="phuong_thuc" value="khac"<?= $ptCu === 'khac' ? ' checked' : '' ?>>
                            <span>Phương thức thanh toán khác</span>
                        </label>

                        <div class="tt-khac" id="ttKhac"<?= $ptCu === 'khac' ? '' : ' hidden' ?>>
                            <select name="pt_khac" aria-label="Phương thức khác">
                                <option value="chuyen_khoan">Chuyển khoản ngân hàng</option>
                                <option value="vi_dien_tu"<?= ($cu['pt_khac'] ?? '') === 'vi_dien_tu' ? ' selected' : '' ?>>Ví điện tử</option>
                            </select>
                        </div>
                    </section>
                </div>

                <aside class="tt-box tt-summary">
                    <h2>Đơn hàng</h2>
                    <?php foreach ($items as $sach): ?>
                    <div class="tt-item">
                        <?php if (!empty($sach['AnhBia'])): ?>
                            <img src="<?= BASE_URL . e($sach['AnhBia']) ?>" alt=""
                                 onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'tt-noimg',textContent:'📖'}))">
                        <?php else: ?>
                            <div class="tt-noimg">📖</div>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($sach['TenSach']) ?></strong>
                            <small><?= e($sach['TacGia']) ?></small>
                            <small><?= dinhDangTien($sach['GiaBan']) ?> × <?= (int)$sach['SL'] ?></small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <p class="tt-note" id="tomTatGhiChu"<?= ($cu['ghi_chu'] ?? $ghiChuDon) === '' ? ' hidden' : '' ?>>Ghi chú: <span id="tomTatGhiChuNoiDung"><?= e($cu['ghi_chu'] ?? $ghiChuDon) ?></span></p>

                    <div class="tt-promo">
                        <label for="ma_code">Mã giảm giá</label>
                        <div class="tt-promo-row">
                            <input type="text" id="ma_code" name="ma_code" maxlength="30"
                                   value="<?= e($maCodeHienTai) ?>" placeholder="Nhập mã (VD: QNU2026)">
                            <button type="submit" id="btnApDungMa" name="ap_dung_ma" value="1" class="tt-promo-btn" formnovalidate>Áp dụng</button>
                        </div>

                        <?php if ($maApDung): ?>
                            <div class="tt-promo-applied">
                                <span>✓ Mã <strong><?= e($maApDung['maCode']) ?></strong> (-<?= dinhDangTien($tienGiam) ?>)</span>
                                <button type="submit" name="bo_ma" value="1" class="tt-promo-remove" formnovalidate>Bỏ mã</button>
                            </div>
                        <?php endif; ?>

                        <?php if ($dsMaKhaDung): ?>
                            <div class="tt-promo-chips">
                                <small>Mã đang hiệu lực (bấm để áp dụng):</small>
                                <div class="tt-promo-chip-list">
                                    <?php foreach ($dsMaKhaDung as $km):
                                        $giamText = $km['LoaiGiam'] === 'phan tram'
                                            ? rtrim(rtrim(number_format((float)$km['GiaTriGiam'], 2, ',', '.'), '0'), ',') . '%'
                                            : dinhDangTien($km['GiaTriGiam']);
                                    ?>
                                        <button type="button" class="tt-promo-chip" data-pick-code="<?= e($km['MaCode']) ?>">
                                            <?= e($km['MaCode']) ?> · Giảm <?= e($giamText) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="tt-row-line">
                        <span>Tạm tính</span>
                        <b><?= dinhDangTien($tong) ?></b>
                    </div>
                    <?php if ($tienGiam > 0): ?>
                        <div class="tt-row-line discount">
                            <span>Giảm giá (<?= e($maApDung['maCode']) ?>)</span>
                            <b>-<?= dinhDangTien($tienGiam) ?></b>
                        </div>
                    <?php endif; ?>
                    <div class="tt-total">
                        <span>Tổng thanh toán</span>
                        <b><?= dinhDangTien($tongThanhToan) ?></b>
                    </div>
                    <button type="submit" name="xac_nhan" value="1" class="tt-btn">Xác nhận đặt hàng</button>
                    <?php if ($tuGio): ?>
                        <a class="tt-back" href="<?= BASE_URL ?>customer/gio-hang.php">← Quay lại giỏ hàng</a>
                    <?php else: ?>
                        <a class="tt-back" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=<?= $maSach ?>">← Quay lại</a>
                    <?php endif; ?>
                </aside>
            </form>

            <script>
            // Chỉ hiện ô chọn phương thức khác khi chọn "Phương thức thanh toán khác"
            document.querySelectorAll('input[name="phuong_thuc"]').forEach(function (r) {
                r.addEventListener('change', function () {
                    document.getElementById('ttKhac').hidden =
                        document.querySelector('input[name="phuong_thuc"]:checked').value !== 'khac';
                });
            });

            // Ghi chú đơn hàng: đếm ký tự và hiện luôn trong phần tóm tắt đơn
            (function () {
                var o = document.getElementById('ghi_chu'), dem = document.getElementById('ghiChuDem'),
                    tt = document.getElementById('tomTatGhiChu'), nd = document.getElementById('tomTatGhiChuNoiDung');
                function capNhat() {
                    dem.textContent = o.value.length;
                    nd.textContent = o.value.trim();
                    tt.hidden = o.value.trim() === '';
                }
                o.addEventListener('input', capNhat);
                capNhat();
            })();

            // Bấm chip mã giảm giá -> điền vào ô mã và tự bấm nút Áp dụng
            document.querySelectorAll('.tt-promo-chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    var inp = document.getElementById('ma_code');
                    var btn = document.getElementById('btnApDungMa');
                    if (inp && btn) {
                        inp.value = chip.getAttribute('data-pick-code') || '';
                        btn.click();
                    }
                });
            });
            </script>
        <?php endif; ?>
    </main>
</div>

<?php include("../layout/footer.php"); ?>
