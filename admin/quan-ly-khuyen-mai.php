<?php
// Quản trị viên quản lý khuyến mãi (mã giảm giá): tạo mới, ngừng / kích hoạt lại.
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);

/* 1. XỬ LÝ FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = $_POST['hanh_dong'] ?? '';

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($hanhDong === 'them') {
        $code    = strtoupper(trim($_POST['ma_code'] ?? ''));
        $loai    = $_POST['loai_giam'] ?? '';
        $giaTri  = (float)($_POST['gia_tri'] ?? 0);
        $toiThieu = (float)($_POST['don_toi_thieu'] ?? 0);
        $soLuong = (int)($_POST['so_luong'] ?? 0);
        $batDau  = str_replace('T', ' ', $_POST['bat_dau'] ?? '');
        $ketThuc = str_replace('T', ' ', $_POST['ket_thuc'] ?? '');
        $maDM    = ($_POST['ma_danh_muc'] ?? '') === '' ? null : (int)$_POST['ma_danh_muc'];

        $loi = '';
        if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) {
            $loi = 'Mã code gồm 3–30 ký tự: chữ, số, dấu - hoặc _.';
        } elseif (!in_array($loai, ['phan tram', 'so tien co dinh'], true)) {
            $loi = 'Loại giảm không hợp lệ.';
        } elseif ($giaTri <= 0 || ($loai === 'phan tram' && $giaTri > 100)) {
            $loi = 'Giá trị giảm không hợp lệ (phần trăm phải từ 1 đến 100).';
        } elseif ($toiThieu < 0 || $soLuong < 0) {
            $loi = 'Đơn tối thiểu và số lượng không được âm.';
        } elseif (strtotime($batDau) === false || strtotime($ketThuc) === false || strtotime($ketThuc) < strtotime($batDau)) {
            $loi = 'Ngày kết thúc phải sau ngày bắt đầu.';
        }

        if ($loi !== '') {
            datThongBao('loi', $loi);
        } else {
            try {
                $stmt = $conn->prepare("INSERT INTO KhuyenMai
                    (MaCode, LoaiGiam, GiaTriGiam, DonToiThieu, SoLuong, NgayBatDau, NgayKetThuc, MaDanhMuc)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssddissi", $code, $loai, $giaTri, $toiThieu, $soLuong, $batDau, $ketThuc, $maDM);
                $stmt->execute();
                datThongBao('ok', 'Đã tạo mã khuyến mãi ' . $code . '.');
            } catch (Throwable $ex) {
                datThongBao('loi', ($conn->errno === 1062 || $ex->getCode() === 1062)
                    ? 'Mã code này đã tồn tại.' : 'Không lưu được khuyến mãi.');
            }
        }
    } elseif ($hanhDong === 'ngung' || $hanhDong === 'kich_hoat') {
        $ma = (int)($_POST['ma_khuyen_mai'] ?? 0);
        if ($hanhDong === 'ngung') {
            $stmt = $conn->prepare("UPDATE KhuyenMai SET TrangThai = 'ngung' WHERE MaKhuyenMai = ?");
        } else {
            // Chỉ kích hoạt lại khi chưa hết hạn
            $stmt = $conn->prepare("UPDATE KhuyenMai SET TrangThai = 'con hieu luc'
                                    WHERE MaKhuyenMai = ? AND NgayKetThuc >= NOW()");
        }
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        $stmt->affected_rows > 0
            ? datThongBao('ok', 'Đã cập nhật khuyến mãi.')
            : datThongBao('loi', 'Không cập nhật được (mã có thể đã hết hạn).');
    }
    quayLai();
}

/* 2. LẤY DỮ LIỆU */
$dsKM = $conn->query("SELECT k.*, d.TenDanhMuc
                      FROM KhuyenMai k LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
                      ORDER BY k.NgayBatDau DESC")->fetch_all(MYSQLI_ASSOC);
$dsDM = $conn->query("SELECT MaDanhMuc, TenDanhMuc FROM DanhMuc ORDER BY TenDanhMuc")->fetch_all(MYSQLI_ASSOC);
$tb = layThongBao();
$bayGio = time();

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1 class="tk-title">Quản lý khuyến mãi</h1>
        <p class="tk-sub">Mã giảm giá cho khách hàng</p>

        <?php if ($tb): ?><div class="ad-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div><?php endif; ?>

        <section class="ad-panel">
            <h2>Tạo mã khuyến mãi</h2>
            <form method="post" class="ad-form">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="them">
                <label>Mã code <input type="text" name="ma_code" maxlength="30" required></label>
                <label>Loại giảm
                    <select name="loai_giam">
                        <option value="phan tram">Phần trăm (%)</option>
                        <option value="so tien co dinh">Số tiền cố định (đ)</option>
                    </select>
                </label>
                <label>Giá trị giảm <input type="number" name="gia_tri" min="1" step="any" required></label>
                <label>Đơn tối thiểu (đ) <input type="number" name="don_toi_thieu" min="0" value="0"></label>
                <label>Số lượng <input type="number" name="so_luong" min="0" value="100"></label>
                <label>Bắt đầu <input type="datetime-local" name="bat_dau" required></label>
                <label>Kết thúc <input type="datetime-local" name="ket_thuc" required></label>
                <label>Danh mục áp dụng
                    <select name="ma_danh_muc">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($dsDM as $d): ?>
                            <option value="<?= (int)$d['MaDanhMuc'] ?>"><?= e($d['TenDanhMuc']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="ad-btn">Tạo mã</button>
            </form>
        </section>

        <section class="ad-panel">
            <?php if (!$dsKM): ?>
                <p class="ad-empty">Chưa có khuyến mãi nào.</p>
            <?php else: ?>
                <div class="ad-table-wrap">
                <table class="ad-table">
                    <tr><th>Mã</th><th>Giảm</th><th>Đơn tối thiểu</th><th>Còn lại</th><th>Thời gian</th><th>Áp dụng</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    <?php foreach ($dsKM as $k):
                        $hetHan = strtotime($k['NgayKetThuc']) < $bayGio;
                        $ngung  = $k['TrangThai'] === 'ngung';
                        if ($ngung)        { $nhan = 'Đã ngừng';    $lop = 'xau'; }
                        elseif ($hetHan)   { $nhan = 'Hết hạn';     $lop = 'xau'; }
                        elseif ((int)$k['SoLuong'] === 0) { $nhan = 'Hết lượt'; $lop = 'cho'; }
                        else               { $nhan = 'Còn hiệu lực'; $lop = 'ok'; } ?>
                        <tr>
                            <td><strong><?= e($k['MaCode']) ?></strong></td>
                            <td><?= $k['LoaiGiam'] === 'phan tram'
                                    ? e(rtrim(rtrim(number_format($k['GiaTriGiam'], 2, ',', '.'), '0'), ',')) . '%'
                                    : e(dinhDangTien($k['GiaTriGiam'])) ?></td>
                            <td><?= e(dinhDangTien($k['DonToiThieu'])) ?></td>
                            <td><?= (int)$k['SoLuong'] ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($k['NgayBatDau']))) ?><br>→ <?= e(date('d/m/Y H:i', strtotime($k['NgayKetThuc']))) ?></td>
                            <td><?= e($k['TenDanhMuc'] ?? 'Tất cả') ?></td>
                            <td><span class="ad-tag <?= $lop ?>"><?= $nhan ?></span></td>
                            <td>
                                <form method="post" class="ad-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="ma_khuyen_mai" value="<?= (int)$k['MaKhuyenMai'] ?>">
                                    <?php if ($ngung): ?>
                                        <?php if (!$hetHan): ?><button class="ad-btn xam" name="hanh_dong" value="kich_hoat">Kích hoạt lại</button><?php endif; ?>
                                    <?php elseif (!$hetHan): ?>
                                        <button class="ad-btn do" name="hanh_dong" value="ngung">Ngừng</button>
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
