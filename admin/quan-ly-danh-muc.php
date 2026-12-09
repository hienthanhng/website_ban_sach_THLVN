<?php
// Quản trị viên quản lý danh mục: thêm, sửa, ẩn/hiện (không xóa để không mất liên kết với sách).
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);

/* 1. XỬ LÝ FORM */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = $_POST['hanh_dong'] ?? '';
    $ma  = (int)($_POST['ma_danh_muc'] ?? 0);
    $ten = trim($_POST['ten'] ?? '');
    $moTa = trim($_POST['mo_ta'] ?? '');

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($hanhDong === 'them' || $hanhDong === 'sua') {
        if ($ten === '' || mb_strlen($ten) > 100) {
            datThongBao('loi', 'Tên danh mục không được để trống và tối đa 100 ký tự.');
            quayLai($hanhDong === 'sua' ? 'sua=' . $ma : '');
        }
        try {
            if ($hanhDong === 'them') {
                $stmt = $conn->prepare("INSERT INTO DanhMuc (TenDanhMuc, MoTa) VALUES (?, ?)");
                $stmt->bind_param("ss", $ten, $moTa);
            } else {
                $stmt = $conn->prepare("UPDATE DanhMuc SET TenDanhMuc = ?, MoTa = ? WHERE MaDanhMuc = ?");
                $stmt->bind_param("ssi", $ten, $moTa, $ma);
            }
            $stmt->execute();
            datThongBao('ok', $hanhDong === 'them' ? 'Đã thêm danh mục.' : 'Đã cập nhật danh mục.');
        } catch (Throwable $ex) {
            // 1062 = trùng tên (cột TenDanhMuc là UNIQUE)
            datThongBao('loi', ($conn->errno === 1062 || $ex->getCode() === 1062)
                ? 'Tên danh mục này đã tồn tại.' : 'Không lưu được danh mục.');
            quayLai($hanhDong === 'sua' ? 'sua=' . $ma : '');
        }
    } elseif ($hanhDong === 'doi_trang_thai') {
        $stmt = $conn->prepare("UPDATE DanhMuc
                                SET TrangThai = IF(TrangThai = 'hien thi', 'an', 'hien thi')
                                WHERE MaDanhMuc = ?");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        datThongBao('ok', 'Đã đổi trạng thái hiển thị.');
    }
    quayLai();
}

/* 2. LẤY DỮ LIỆU */
$dsDM = $conn->query("SELECT d.MaDanhMuc, d.TenDanhMuc, d.MoTa, d.TrangThai, COUNT(s.MaSach) AS SoSach
                      FROM DanhMuc d LEFT JOIN Sach s ON s.MaDanhMuc = d.MaDanhMuc
                      GROUP BY d.MaDanhMuc, d.TenDanhMuc, d.MoTa, d.TrangThai
                      ORDER BY d.TenDanhMuc")->fetch_all(MYSQLI_ASSOC);

// Đang sửa danh mục nào? (?sua=ID)
$dangSua = null;
if (isset($_GET['sua'])) {
    foreach ($dsDM as $d) {
        if ((int)$d['MaDanhMuc'] === (int)$_GET['sua']) {
            $dangSua = $d;
        }
    }
}
$tb = layThongBao();

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1 class="tk-title">Quản lý danh mục</h1>
        <p class="tk-sub">Thể loại sách của cửa hàng</p>

        <?php if ($tb): ?><div class="ad-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div><?php endif; ?>

        <section class="ad-panel">
            <h2><?= $dangSua ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2>
            <form method="post" class="ad-form">
                <?= csrfField() ?>
                <input type="hidden" name="hanh_dong" value="<?= $dangSua ? 'sua' : 'them' ?>">
                <input type="hidden" name="ma_danh_muc" value="<?= $dangSua ? (int)$dangSua['MaDanhMuc'] : 0 ?>">
                <label>Tên danh mục
                    <input type="text" name="ten" maxlength="100" required value="<?= e($dangSua['TenDanhMuc'] ?? '') ?>">
                </label>
                <label>Mô tả
                    <textarea name="mo_ta" rows="2"><?= e($dangSua['MoTa'] ?? '') ?></textarea>
                </label>
                <button class="ad-btn"><?= $dangSua ? 'Lưu' : 'Thêm' ?></button>
                <?php if ($dangSua): ?><a class="ad-btn xam" href="quan-ly-danh-muc.php">Hủy</a><?php endif; ?>
            </form>
        </section>

        <section class="ad-panel">
            <?php if (!$dsDM): ?>
                <p class="ad-empty">Chưa có danh mục nào.</p>
            <?php else: ?>
                <div class="ad-table-wrap">
                <table class="ad-table">
                    <tr><th>Tên danh mục</th><th>Mô tả</th><th>Số sách</th><th>Trạng thái</th><th>Thao tác</th></tr>
                    <?php foreach ($dsDM as $d): $hien = $d['TrangThai'] === 'hien thi'; ?>
                        <tr>
                            <td><?= e($d['TenDanhMuc']) ?></td>
                            <td><?= e($d['MoTa']) ?></td>
                            <td><?= (int)$d['SoSach'] ?></td>
                            <td><span class="ad-tag <?= $hien ? 'ok' : 'xau' ?>"><?= $hien ? 'Đang hiển thị' : 'Đang ẩn' ?></span></td>
                            <td>
                                <a class="ad-btn" href="?sua=<?= (int)$d['MaDanhMuc'] ?>">Sửa</a>
                                <form method="post" class="ad-inline" style="display:inline-flex">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="ma_danh_muc" value="<?= (int)$d['MaDanhMuc'] ?>">
                                    <button class="ad-btn xam" name="hanh_dong" value="doi_trang_thai"><?= $hien ? 'Ẩn' : 'Hiện' ?></button>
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
