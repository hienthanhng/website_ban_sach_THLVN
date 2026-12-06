<?php
require_once("../both/auth_check.php");
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được

// Mã chống giả mạo yêu cầu (CSRF) cho nút Duyệt / Từ chối
if (empty($_SESSION['csrf_ds'])) {
    $_SESSION['csrf_ds'] = bin2hex(random_bytes(32));
}

/* 1. XỬ LÝ NÚT DUYỆT / TỪ CHỐI (gửi bằng POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = is_string($_POST['hanh_dong'] ?? null) ? $_POST['hanh_dong'] : '';
    $ma       = (int) ($_POST['ma'] ?? 0);
    $lyDo     = is_string($_POST['ly_do'] ?? null) ? trim($_POST['ly_do']) : '';
    $csrf     = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';

    if (!hash_equals($_SESSION['csrf_ds'], $csrf)) {
        $_SESSION['ds_tb'] = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
    } elseif ($hanhDong === 'duyet') {
        $stmt = $conn->prepare("UPDATE Sach SET TrangThaiDuyet = 'da duyet', LyDoTuChoi = NULL
                                WHERE MaSach = ? AND TrangThaiDuyet = 'cho duyet'");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        $_SESSION['ds_tb'] = $stmt->affected_rows === 1
            ? ['ok', 'Đã duyệt sách. Sách này đã hiện cho khách hàng.']
            : ['loi', 'Không thể duyệt: sách không tồn tại hoặc đã được xử lý.'];
    } elseif ($hanhDong === 'tu_choi') {
        if (mb_strlen($lyDo) < 5 || mb_strlen($lyDo) > 500) {
            $_SESSION['ds_tb'] = ['loi', 'Vui lòng nhập lý do từ chối (5-500 ký tự).'];
        } else {
            $stmt = $conn->prepare("UPDATE Sach SET TrangThaiDuyet = 'bi tu choi', LyDoTuChoi = ?
                                    WHERE MaSach = ? AND TrangThaiDuyet = 'cho duyet'");
            $stmt->bind_param("si", $lyDo, $ma);
            $stmt->execute();
            $_SESSION['ds_tb'] = $stmt->affected_rows === 1
                ? ['ok', 'Đã từ chối sách.']
                : ['loi', 'Không thể từ chối: sách không tồn tại hoặc đã được xử lý.'];
        }
    }
    header("Location: " . $_SERVER['REQUEST_URI']);  // quay lại đúng tab, giữ cả ô tìm kiếm
    exit();
}
// Thông báo kết quả của lần thao tác trước (chỉ hiện một lần).
$tb = $_SESSION['ds_tb'] ?? null;
unset($_SESSION['ds_tb']);

/* 2. Bộ lọc: tab trạng thái duyệt + tìm kiếm */
$cacTab = [
    'cho duyet'  => 'Chờ duyệt',
    'da duyet'   => 'Đã duyệt',
    'bi tu choi' => 'Bị từ chối',
];
$tab = in_array($_GET['tab'] ?? '', array_keys($cacTab), true) ? $_GET['tab'] : 'cho duyet';
$q   = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

/* 3. Đếm số sách của từng tab (hiện cạnh tên tab) */
$demTab = array_fill_keys(array_keys($cacTab), 0);
$rs = $conn->query("SELECT TrangThaiDuyet, COUNT(*) FROM Sach GROUP BY TrangThaiDuyet");
while ($d = $rs->fetch_row()) {
    $demTab[$d[0]] = (int) $d[1];
}

/* 4. Lấy danh sách sách của tab đang chọn */
$like = '%' . addcslashes($q, '%_\\') . '%';
$stmt = $conn->prepare(
    "SELECT s.MaSach, s.TenSach, s.TacGia, s.NhaXuatBan, s.NamXuatBan, s.ISBN, s.GiaBan,
            s.AnhBia, s.NgayTao, s.LyDoTuChoi, d.TenDanhMuc
       FROM Sach s
       JOIN DanhMuc d ON d.MaDanhMuc = s.MaDanhMuc
      WHERE s.TrangThaiDuyet = ?
        AND (? = '' OR s.TenSach LIKE ? OR s.TacGia LIKE ? OR s.ISBN LIKE ?)
      ORDER BY s.NgayTao DESC");
$stmt->bind_param("sssss", $tab, $q, $like, $like, $like);
$stmt->execute();
$dsSach = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include("../layout/header.php");
?>

<link rel="stylesheet" href="<?= BASE_URL ?>css/duyet-sach.css">

<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <div>
            <h1 class="ds-title">Duyệt sách</h1>
            <p class="ds-sub">Sách do nhân viên thêm vào chỉ hiện cho khách hàng sau khi được duyệt</p>
        </div>

        <?php if ($tb): ?>
            <div class="ds-tb ds-tb-<?= e($tb[0]) ?>" role="status"><?= e($tb[1]) ?></div>
        <?php endif; ?>

        <!-- 3 tab: Chờ duyệt / Đã duyệt / Bị từ chối -->
        <nav class="ds-tabs" aria-label="Lọc theo trạng thái duyệt">
            <?php foreach ($cacTab as $khoa => $ten): ?>
                <a class="ds-tab<?= $khoa === $tab ? ' active' : '' ?>"
                   href="?tab=<?= urlencode($khoa) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">
                    <?= e($ten) ?> <span class="ds-so"><?= $demTab[$khoa] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Ô tìm kiếm (giữ nguyên tab đang chọn) -->
        <form class="ds-loc" method="get">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên sách, tác giả, ISBN..." aria-label="Tìm sách">
            <button type="submit" class="ds-btn">Tìm</button>
            <?php if ($q !== ''): ?>
                <a class="ds-xoa-loc" href="?tab=<?= urlencode($tab) ?>">Xóa tìm kiếm</a>
            <?php endif; ?>
        </form>

        <!-- PHẦN 3 (bảng sách) sẽ dán ngay dưới dòng này -->
                 <!-- Bảng sách -->
        <section class="ds-panel">
            <p class="ds-dem">Có <b><?= count($dsSach) ?></b> sách trong mục "<?= e($cacTab[$tab]) ?>"</p>

            <?php if (!$dsSach): ?>
                <p class="ds-empty">Không có sách nào.</p>
            <?php else: ?>
                <div class="ds-cuon">
                    <table class="ds-table">
                        <thead>
                            <tr>
                                <th scope="col">Bìa</th>
                                <th scope="col">Sách</th>
                                <th scope="col">ISBN</th>
                                <th scope="col" class="r">Giá bán</th>
                                <th scope="col">Danh mục</th>
                                <th scope="col">Ngày gửi</th>
                                <th scope="col" class="r"><?= $tab === 'bi tu choi' ? 'Lý do từ chối' : ($tab === 'cho duyet' ? 'Thao tác' : 'Trạng thái') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dsSach as $s): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($s['AnhBia'])): ?>
                                            <img class="ds-bia" src="<?= BASE_URL . e($s['AnhBia']) ?>" alt="Bìa <?= e($s['TenSach']) ?>"
                                                onerror="this.outerHTML='<span class=ds-bia-trong>📖</span>'">
                                        <?php else: ?>
                                            <span class="ds-bia-trong">📖</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <b><?= e($s['TenSach']) ?></b>
                                        <small class="ds-phu">
                                            <?= e($s['TacGia'] ?: 'Chưa rõ tác giả') ?>
                                            <?php if ($s['NhaXuatBan']): ?> · <?= e($s['NhaXuatBan']) ?><?php endif; ?>
                                            <?php if ($s['NamXuatBan']): ?> (<?= (int) $s['NamXuatBan'] ?>)<?php endif; ?>
                                        </small>
                                    </td>
                                    <td><?= e($s['ISBN'] ?: '—') ?></td>
                                    <td class="r"><?= e(dinhDangTien($s['GiaBan'])) ?></td>
                                    <td><?= e($s['TenDanhMuc']) ?></td>
                                    <td><?= e(date('d/m/Y', strtotime($s['NgayTao']))) ?></td>
                                    <td class="r">
                                        <?php if ($tab === 'cho duyet'): ?>
                                            <div class="ds-hanhdong">
                                                <!-- Nút Duyệt: gửi thẳng -->
                                                <form method="post" class="ds-inline">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_ds']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="duyet">
                                                    <input type="hidden" name="ma" value="<?= (int) $s['MaSach'] ?>">
                                                    <button type="submit" class="ds-btn-nho">Duyệt</button>
                                                </form>
                                                <!-- Nút Từ chối: bấm ra ô nhập lý do -->
                                                <details class="ds-tuchoi">
                                                    <summary class="ds-btn-nho ds-do">Từ chối</summary>
                                                    <form method="post" class="ds-form-tuchoi">
                                                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_ds']) ?>">
                                                        <input type="hidden" name="hanh_dong" value="tu_choi">
                                                        <input type="hidden" name="ma" value="<?= (int) $s['MaSach'] ?>">
                                                        <label>Lý do từ chối *
                                                            <input type="text" name="ly_do" minlength="5" maxlength="500" required>
                                                        </label>
                                                        <button type="submit" class="ds-btn-nho ds-do">Xác nhận từ chối</button>
                                                    </form>
                                                </details>
                                            </div>
                                        <?php elseif ($tab === 'bi tu choi'): ?>
                                            <small class="ds-lydo"><?= e($s['LyDoTuChoi'] ?: '—') ?></small>
                                        <?php else: ?>
                                            <span class="ds-nhan">Đã duyệt</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>

<?php include("../layout/footer.php"); ?>