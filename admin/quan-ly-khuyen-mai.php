<?php
// Quản trị viên quản lý khuyến mãi (mã giảm giá): tạo mới, sửa, ngừng / kích hoạt lại, xóa mã chưa dùng.
// Sử dụng CtrlQuanLyKhuyenMai để đồng bộ logic & validate.
require_once("../both/auth_check.php");
require_once("../functions.php");
require_once("../controllers/CtrlQuanLyKhuyenMai.php");
requireRole(ROLE_ADMIN);

$ctrlKM = new CtrlQuanLyKhuyenMai($conn);

/* 1. XỬ LÝ FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = $_POST['hanh_dong'] ?? '';
    $maKM     = (int)($_POST['ma_khuyen_mai'] ?? 0);

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($hanhDong === 'them' || $hanhDong === 'sua') {
        $thongTin = [
            'ma'          => $hanhDong === 'sua' ? $maKM : 0,
            'code'        => (string)($_POST['ma_code'] ?? ''),
            'loai'        => (string)($_POST['loai_giam'] ?? ''),
            'giaTri'      => (string)($_POST['gia_tri'] ?? ''),
            'donToiThieu' => (string)($_POST['don_toi_thieu'] ?? '0'),
            'soLuong'     => (string)($_POST['so_luong'] ?? ''),
            'batDau'      => (string)($_POST['bat_dau'] ?? ''),
            'ketThuc'     => (string)($_POST['ket_thuc'] ?? ''),
            'maDanhMuc'   => (string)($_POST['ma_danh_muc'] ?? ''),
        ];
        if ($ctrlKM->luuMaGiamGia($thongTin)) {
            datThongBao('ok', $hanhDong === 'sua' ? 'Đã cập nhật mã khuyến mãi.' : 'Đã tạo mã khuyến mãi ' . strtoupper(trim($thongTin['code'])) . '.');
            quayLai();
        } else {
            datThongBao('loi', implode(' ', $ctrlKM->loi));
            quayLai($hanhDong === 'sua' ? 'sua=' . $maKM : '');
        }
    } elseif ($hanhDong === 'ngung' || $hanhDong === 'kich_hoat') {
        $km = $ctrlKM->layMaGiamGia($maKM);
        if (!$km) {
            datThongBao('loi', 'Không tìm thấy khuyến mãi.');
        } elseif ($hanhDong === 'kich_hoat' && strtotime($km->ngayKetThuc) < time()) {
            datThongBao('loi', 'Không thể kích hoạt lại mã đã hết hạn.');
        } else {
            $ok = $ctrlKM->maGiamGiaModel->setTrangThai($maKM, $hanhDong === 'ngung' ? 'ngung' : 'con hieu luc');
            datThongBao($ok ? 'ok' : 'loi', $ok ? 'Đã cập nhật khuyến mãi.' : 'Không cập nhật được khuyến mãi.');
        }
    } elseif ($hanhDong === 'xoa') {
        if ($ctrlKM->xoaMaGiamGia($maKM)) {
            datThongBao('ok', 'Đã xóa mã khuyến mãi.');
        } else {
            datThongBao('loi', implode(' ', $ctrlKM->loi));
        }
    }
    quayLai();
}

/* 2. LẤY DỮ LIỆU */
$dsKM    = $ctrlKM->layDanhSachMa();
$dsDM    = $ctrlKM->layDanhMucChoChon();
$dangSua = isset($_GET['sua']) ? $ctrlKM->layMaGiamGia((int)$_GET['sua']) : null;
$tb      = layThongBao();

$tieuDe = 'Quản lý khuyến mãi';
include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1 class="tk-title">Quản lý khuyến mãi</h1>
        <p class="tk-sub">Tạo, chỉnh sửa, tạm ngừng hoặc xóa mã giảm giá cho khách hàng</p>

        <?php if ($tb): ?><div class="ad-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div><?php endif; ?>

        <section class="ad-panel">
            <h2><?= $dangSua ? 'Sửa mã khuyến mãi #' . (int)$dangSua->maGiamGia : 'Tạo mã khuyến mãi' ?></h2>
            <form method="post" class="ad-form">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="<?= $dangSua ? 'sua' : 'them' ?>">
                <?php if ($dangSua): ?>
                    <input type="hidden" name="ma_khuyen_mai" value="<?= (int)$dangSua->maGiamGia ?>">
                <?php endif; ?>
                <label>Mã code
                    <input type="text" name="ma_code" maxlength="30"
                           value="<?= e($dangSua ? $dangSua->maCode : '') ?>"
                           <?= $dangSua ? 'readonly' : 'required' ?>>
                </label>
                <label>Loại giảm
                    <select name="loai_giam">
                        <option value="phan tram"<?= $dangSua && $dangSua->loaiGiam === 'phan tram' ? ' selected' : '' ?>>Phần trăm (%)</option>
                        <option value="so tien co dinh"<?= $dangSua && $dangSua->loaiGiam === 'so tien co dinh' ? ' selected' : '' ?>>Số tiền cố định (đ)</option>
                    </select>
                </label>
                <label>Giá trị giảm <input type="number" name="gia_tri" min="1" step="any" value="<?= e($dangSua ? (string)(float)$dangSua->giaTriGiam : '') ?>" required></label>
                <label>Đơn tối thiểu (đ) <input type="number" name="don_toi_thieu" min="0" value="<?= e($dangSua ? (string)(float)$dangSua->donToiThieu : '0') ?>"></label>
                <label>Số lượt dùng <input type="number" name="so_luong" min="1" value="<?= e($dangSua ? (string)$dangSua->soLuong : '100') ?>" required></label>
                <label>Bắt đầu <input type="datetime-local" name="bat_dau" value="<?= e($dangSua ? date('Y-m-d\TH:i', strtotime($dangSua->ngayBatDau)) : '') ?>" required></label>
                <label>Kết thúc <input type="datetime-local" name="ket_thuc" value="<?= e($dangSua ? date('Y-m-d\TH:i', strtotime($dangSua->ngayKetThuc)) : '') ?>" required></label>
                <label>Danh mục áp dụng
                    <select name="ma_danh_muc">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($dsDM as $d): ?>
                            <option value="<?= (int)$d->maDanhMuc ?>"<?= $dangSua && (int)$dangSua->maDanhMuc === (int)$d->maDanhMuc ? ' selected' : '' ?>><?= e($d->tenTheLoai) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="ad-btn"><?= $dangSua ? 'Lưu thay đổi' : 'Tạo mã' ?></button>
                <?php if ($dangSua): ?><a class="ad-btn xam" href="quan-ly-khuyen-mai.php">Hủy sửa</a><?php endif; ?>
            </form>
        </section>

        <section class="ad-panel">
            <?php if (!$dsKM): ?>
                <p class="ad-empty">Chưa có khuyến mãi nào.</p>
            <?php else: ?>
                <div class="ad-table-wrap">
                <table class="ad-table">
                    <tr><th>Mã</th><th>Giảm</th><th>Đơn tối thiểu</th><th>Đã dùng / Tổng</th><th>Thời gian</th><th>Áp dụng</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    <?php foreach ($dsKM as $k):
                        $ttThat = $ctrlKM->kiemTraTrangThaiMa($k);
                        $nhanMap = [
                            'ngung'    => ['Đã ngừng',     'xau'],
                            'het_han'  => ['Hết hạn',      'xau'],
                            'sap'      => ['Sắp diễn ra',  'cho'],
                            'het_luot' => ['Hết lượt',     'cho'],
                            'chay'     => ['Còn hiệu lực', 'ok'],
                        ];
                        [$nhan, $lop] = $nhanMap[$ttThat] ?? [$k->trangThai, 'cho'];
                    ?>
                        <tr>
                            <td><strong><?= e($k->maCode) ?></strong></td>
                            <td><?= $k->loaiGiam === 'phan tram'
                                    ? e(rtrim(rtrim(number_format((float)$k->giaTriGiam, 2, ',', '.'), '0'), ',')) . '%'
                                    : e(dinhDangTien($k->giaTriGiam)) ?></td>
                            <td><?= e(dinhDangTien($k->donToiThieu)) ?></td>
                            <td><?= (int)$k->daDung ?> / <?= (int)$k->soLuong ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($k->ngayBatDau))) ?><br>→ <?= e(date('d/m/Y H:i', strtotime($k->ngayKetThuc))) ?></td>
                            <td><?= e($k->tenDanhMuc ?? 'Tất cả') ?></td>
                            <td><span class="ad-tag <?= $lop ?>"><?= $nhan ?></span></td>
                            <td>
                                <a class="ad-btn" href="?sua=<?= (int)$k->maGiamGia ?>">Sửa</a>
                                <form method="post" class="ad-inline" style="display:inline-flex">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="ma_khuyen_mai" value="<?= (int)$k->maGiamGia ?>">
                                    <?php if ($k->trangThai === 'ngung'): ?>
                                        <?php if ($ttThat !== 'het_han'): ?><button class="ad-btn xam" name="hanh_dong" value="kich_hoat">Kích hoạt lại</button><?php endif; ?>
                                    <?php elseif ($ttThat !== 'het_han'): ?>
                                        <button class="ad-btn do" name="hanh_dong" value="ngung">Ngừng</button>
                                    <?php endif; ?>
                                    <?php if ($k->soDon === 0): ?>
                                        <button class="ad-btn do" name="hanh_dong" value="xoa" onclick="return confirm('Xóa mã <?= e($k->maCode) ?>?');">Xóa</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
<?php include("../layout/footer.php"); ?>
