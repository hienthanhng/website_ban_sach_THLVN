<?php
// Quản trị viên duyệt sách: Duyệt hoặc Từ chối (bắt buộc ghi lý do khi từ chối).
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);

/* 1. XỬ LÝ FORM (làm TRƯỚC khi in HTML để còn chuyển trang được) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maSach = (int)($_POST['ma_sach'] ?? 0);
    $hanhDong = $_POST['hanh_dong'] ?? '';
    $lyDo = trim($_POST['ly_do'] ?? '');

    if (!csrfHopLe()) {
        datThongBao('loi', 'Phiên làm việc không hợp lệ, hãy thử lại.');
    } elseif ($maSach <= 0) {
        datThongBao('loi', 'Không xác định được cuốn sách.');
    } elseif ($hanhDong === 'duyet') {
        $stmt = $conn->prepare("UPDATE Sach SET TrangThaiDuyet = 'da duyet', LyDoTuChoi = NULL
                                WHERE MaSach = ? AND TrangThaiDuyet = 'cho duyet'");
        $stmt->bind_param("i", $maSach);
        $stmt->execute();
        $stmt->affected_rows > 0
            ? datThongBao('ok', 'Đã duyệt sách.')
            : datThongBao('loi', 'Sách không còn ở trạng thái chờ duyệt.');
    } elseif ($hanhDong === 'tu choi') {
        if ($lyDo === '') {
            datThongBao('loi', 'Phải nhập lý do khi từ chối sách.');
        } else {
            $stmt = $conn->prepare("UPDATE Sach SET TrangThaiDuyet = 'bi tu choi', LyDoTuChoi = ?
                                    WHERE MaSach = ? AND TrangThaiDuyet = 'cho duyet'");
            $stmt->bind_param("si", $lyDo, $maSach);
            $stmt->execute();
            $stmt->affected_rows > 0
                ? datThongBao('ok', 'Đã từ chối sách.')
                : datThongBao('loi', 'Sách không còn ở trạng thái chờ duyệt.');
        }
    }
    quayLai('tab=' . urlencode($_POST['tab'] ?? 'cho duyet'));
}

/* 2. LẤY DỮ LIỆU */
$cacTab = ['cho duyet' => 'Chờ duyệt', 'da duyet' => 'Đã duyệt', 'bi tu choi' => 'Bị từ chối'];
$tab = $_GET['tab'] ?? 'cho duyet';
if (!isset($cacTab[$tab])) {
    $tab = 'cho duyet';
}

$stmt = $conn->prepare("SELECT s.MaSach, s.TenSach, s.TacGia, s.GiaBan, s.SoLuongTon, s.NgayTao,
                               s.LyDoTuChoi, d.TenDanhMuc
                        FROM Sach s JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
                        WHERE s.TrangThaiDuyet = ?
                        ORDER BY s.NgayTao DESC");
$stmt->bind_param("s", $tab);
$stmt->execute();
$dsSach = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Đếm số sách mỗi tab
$soLuong = array_fill_keys(array_keys($cacTab), 0);
foreach ($conn->query("SELECT TrangThaiDuyet, COUNT(*) AS n FROM Sach GROUP BY TrangThaiDuyet") as $r) {
    $soLuong[$r['TrangThaiDuyet']] = (int)$r['n'];
}
$tb = layThongBao();

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1 class="tk-title">Duyệt sách</h1>
        <p class="tk-sub">Kiểm tra sách mới trước khi hiển thị cho khách hàng</p>

        <?php if ($tb): ?><div class="ad-flash <?= e($tb[0]) ?>" role="alert"><?= e($tb[1]) ?></div><?php endif; ?>

        <nav class="ad-tabs">
            <?php foreach ($cacTab as $ma => $ten): ?>
                <a href="?tab=<?= urlencode($ma) ?>" class="<?= $ma === $tab ? 'on' : '' ?>"><?= e($ten) ?> (<?= $soLuong[$ma] ?>)</a>
            <?php endforeach; ?>
        </nav>

        <section class="ad-panel">
            <?php if (!$dsSach): ?>
                <p class="ad-empty">Không có sách nào trong mục này.</p>
            <?php else: ?>
                <div class="ad-table-wrap">
                <table class="ad-table">
                    <tr><th>Tên sách</th><th>Tác giả</th><th>Danh mục</th><th>Giá bán</th><th>Tồn</th><th>Ngày tạo</th><th>Thao tác</th></tr>
                    <?php foreach ($dsSach as $s): ?>
                        <tr>
                            <td><a href="chi-tiet-sach.php?id=<?= (int)$s['MaSach'] ?>"><?= e($s['TenSach']) ?></a></td>
                            <td><?= e($s['TacGia']) ?></td>
                            <td><?= e($s['TenDanhMuc']) ?></td>
                            <td><?= e(dinhDangTien($s['GiaBan'])) ?></td>
                            <td><?= (int)$s['SoLuongTon'] ?></td>
                            <td><?= e(date('d/m/Y', strtotime($s['NgayTao']))) ?></td>
                            <td>
                            <?php if ($tab === 'cho duyet'): ?>
                                <form method="post" class="ad-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="ma_sach" value="<?= (int)$s['MaSach'] ?>">
                                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                    <button class="ad-btn" name="hanh_dong" value="duyet">Duyệt</button>
                                </form>
                                <form method="post" class="ad-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="ma_sach" value="<?= (int)$s['MaSach'] ?>">
                                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                    <input type="text" name="ly_do" placeholder="Lý do từ chối" required>
                                    <button class="ad-btn do" name="hanh_dong" value="tu choi">Từ chối</button>
                                </form>
                            <?php elseif ($tab === 'bi tu choi'): ?>
                                <span class="ad-tag xau">Lý do: <?= e($s['LyDoTuChoi']) ?></span>
                            <?php else: ?>
                                <span class="ad-tag ok">Đã duyệt</span>
                            <?php endif; ?>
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
