<?php
// Xem chi tiết một cuốn sách (từ trang Duyệt sách bấm vào tên sách) và duyệt / từ chối ngay tại đây.
require_once("../both/auth_check.php");
require_once("../functions.php");
requireRole(ROLE_ADMIN);

$maSach = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT s.*, d.TenDanhMuc,
                               (SELECT COUNT(*) FROM DanhGia g WHERE g.MaSach = s.MaSach) AS SoDanhGia,
                               (SELECT AVG(g.SoSao) FROM DanhGia g WHERE g.MaSach = s.MaSach) AS SaoTB
                        FROM Sach s JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
                        WHERE s.MaSach = ?");
$stmt->bind_param("i", $maSach);
$stmt->execute();
$s = $stmt->get_result()->fetch_assoc();

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/admin.css">
<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
    <?php if (!$s): ?>
        <h1 class="tk-title">Không tìm thấy sách</h1>
        <p><a class="ad-btn xam" href="duyet-sach.php">← Quay lại Duyệt sách</a></p>
    <?php else:
        $nhanDuyet = ['cho duyet' => ['Chờ duyệt', 'cho'], 'da duyet' => ['Đã duyệt', 'ok'], 'bi tu choi' => ['Bị từ chối', 'xau']];
        [$nhan, $lop] = $nhanDuyet[$s['TrangThaiDuyet']];
        $nhanBan = ['dang ban' => 'Đang bán', 'ngung ban' => 'Ngừng bán', 'an' => 'Đang ẩn']; ?>
        <p><a class="ad-btn xam" href="duyet-sach.php?tab=<?= urlencode($s['TrangThaiDuyet']) ?>">← Quay lại Duyệt sách</a></p>
        <h1 class="tk-title"><?= e($s['TenSach']) ?></h1>
        <p class="tk-sub">Chi tiết sách &nbsp;<span class="ad-tag <?= $lop ?>"><?= e($nhan) ?></span></p>

        <section class="ad-panel" style="display:flex; gap:24px; flex-wrap:wrap">
            <?php if (!empty($s['AnhBia'])): ?>
                <img src="<?= BASE_URL . e($s['AnhBia']) ?>" alt="Bìa sách"
                     style="width:200px; max-width:100%; height:auto; border-radius:8px; align-self:flex-start"
                     onerror="this.style.display='none'">
            <?php endif; ?>
            <div style="flex:1; min-width:260px">
                <table class="ad-table">
                    <tr><th>Tác giả</th><td><?= e($s['TacGia'] ?? '') ?></td></tr>
                    <tr><th>Nhà xuất bản</th><td><?= e($s['NhaXuatBan'] ?? '') ?></td></tr>
                    <tr><th>Năm xuất bản</th><td><?= e($s['NamXuatBan'] ?? '') ?></td></tr>
                    <tr><th>ISBN</th><td><?= e($s['ISBN'] ?? '') ?></td></tr>
                    <tr><th>Danh mục</th><td><?= e($s['TenDanhMuc']) ?></td></tr>
                    <tr><th>Giá bán</th><td><?= e(dinhDangTien($s['GiaBan'])) ?></td></tr>
                    <tr><th>Tồn kho (số lượng nhập)</th><td><?= (int)$s['SoLuongTon'] ?></td></tr>
                    <tr><th>Trạng thái bán</th><td><?php if ($s['TrangThaiDuyet'] === 'da duyet'): ?><?= e($nhanBan[$s['TrangThai']] ?? $s['TrangThai']) ?><?php else: ?>Chưa bán <span class="ad-note">(sách chưa được duyệt nên khách hàng chưa thấy)</span><?php endif; ?></td></tr>
                    <tr><th>Ngày tạo</th><td><?= e(date('d/m/Y H:i', strtotime($s['NgayTao']))) ?></td></tr>
                    <tr><th>Đánh giá</th><td><?= (int)$s['SoDanhGia'] > 0
                        ? e(number_format((float)$s['SaoTB'], 1)) . ' / 5 (' . (int)$s['SoDanhGia'] . ' lượt)'
                        : 'Chưa có đánh giá' ?></td></tr>
                </table>
            </div>
        </section>

        <section class="ad-panel">
            <h2>Mô tả</h2>
            <p><?= $s['MoTa'] !== null && trim($s['MoTa']) !== '' ? nl2br(e($s['MoTa'])) : '<span class="ad-note">Chưa có mô tả.</span>' ?></p>
        </section>

        <?php if ($s['TrangThaiDuyet'] === 'bi tu choi'): ?>
            <section class="ad-panel"><h2>Lý do từ chối</h2><p><?= e($s['LyDoTuChoi'] ?? '') ?></p></section>
        <?php elseif ($s['TrangThaiDuyet'] === 'cho duyet'): ?>
            <section class="ad-panel">
                <h2>Quyết định</h2>
                <form method="post" action="duyet-sach.php" class="ad-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="ma_sach" value="<?= (int)$s['MaSach'] ?>">
                    <input type="hidden" name="tab" value="cho duyet">
                    <button class="ad-btn" name="hanh_dong" value="duyet">Duyệt sách</button>
                </form>
                <form method="post" action="duyet-sach.php" class="ad-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="ma_sach" value="<?= (int)$s['MaSach'] ?>">
                    <input type="hidden" name="tab" value="cho duyet">
                    <input type="text" name="ly_do" placeholder="Lý do từ chối" required>
                    <button class="ad-btn do" name="hanh_dong" value="tu choi">Từ chối</button>
                </form>
            </section>
        <?php endif; ?>
    <?php endif; ?>
    </main>
</div>
<?php include("../layout/footer.php"); ?>
