<?php
require_once("../both/auth_check.php");
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được

// Mã chống giả mạo yêu cầu (CSRF) cho các nút Thêm / Sửa / Ẩn-Hiện / Xóa
if (empty($_SESSION['csrf_qd'])) {
    $_SESSION['csrf_qd'] = bin2hex(random_bytes(32));
}

/* 1. XỬ LÝ CÁC NÚT (gửi bằng POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = is_string($_POST['hanh_dong'] ?? null) ? $_POST['hanh_dong'] : '';
    $ma       = (int) ($_POST['ma'] ?? 0);
    $ten      = is_string($_POST['ten'] ?? null) ? trim($_POST['ten']) : '';
    $moTa     = is_string($_POST['mo_ta'] ?? null) ? trim($_POST['mo_ta']) : '';
    $csrf     = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';

    if (!hash_equals($_SESSION['csrf_qd'], $csrf)) {
        $_SESSION['qd_tb'] = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];

    } elseif ($hanhDong === 'them' || $hanhDong === 'sua') {
        // Kiểm tra dữ liệu nhập
        $loi = '';
        if (mb_strlen($ten) < 2 || mb_strlen($ten) > 100) {
            $loi = 'Tên danh mục từ 2 đến 100 ký tự.';
        } elseif (mb_strlen($moTa) > 500) {
            $loi = 'Mô tả tối đa 500 ký tự.';
        } else {
            // Tên không được trùng danh mục khác (không phân biệt hoa thường)
            $stmt = $conn->prepare("SELECT 1 FROM DanhMuc WHERE TenDanhMuc = ? AND MaDanhMuc <> ? LIMIT 1");
            $maLoaiTru = $hanhDong === 'sua' ? $ma : 0;
            $stmt->bind_param("si", $ten, $maLoaiTru);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $loi = 'Tên danh mục này đã tồn tại.';
            }
        }

        if ($loi !== '') {
            $_SESSION['qd_tb'] = ['loi', $loi];
        } else {
            $moTaLuu = $moTa === '' ? null : $moTa;
            try {
                if ($hanhDong === 'them') {
                    $stmt = $conn->prepare("INSERT INTO DanhMuc (TenDanhMuc, MoTa) VALUES (?, ?)");
                    $stmt->bind_param("ss", $ten, $moTaLuu);
                    $stmt->execute();
                    $_SESSION['qd_tb'] = ['ok', 'Đã thêm danh mục "' . $ten . '".'];
                } else {
                    $stmt = $conn->prepare("UPDATE DanhMuc SET TenDanhMuc = ?, MoTa = ? WHERE MaDanhMuc = ?");
                    $stmt->bind_param("ssi", $ten, $moTaLuu, $ma);
                    $stmt->execute();
                    // Lưu ý: nếu không đổi gì thì affected_rows = 0 nhưng vẫn là thành công
                    $_SESSION['qd_tb'] = ['ok', 'Đã lưu danh mục "' . $ten . '".'];
                }
            } catch (mysqli_sql_exception $ex) {
                $_SESSION['qd_tb'] = ['loi', $ex->getCode() === 1062
                    ? 'Tên danh mục này đã tồn tại.'
                    : 'Có lỗi hệ thống, vui lòng thử lại sau.'];
            }
        }

    } elseif ($hanhDong === 'doi_tt') {
        // Đổi qua lại: đang hiển thị -> ẩn, đang ẩn -> hiển thị
        $stmt = $conn->prepare("UPDATE DanhMuc
                                SET TrangThai = IF(TrangThai = 'hien thi', 'an', 'hien thi')
                                WHERE MaDanhMuc = ?");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        $_SESSION['qd_tb'] = $stmt->affected_rows === 1
            ? ['ok', 'Đã đổi trạng thái danh mục.']
            : ['loi', 'Không tìm thấy danh mục.'];

    } elseif ($hanhDong === 'xoa') {
        // Chỉ xóa khi KHÔNG còn sách và KHÔNG có khuyến mãi nào dùng danh mục này
        // (xóa danh mục có khuyến mãi sẽ làm khuyến mãi đó áp dụng cho toàn sàn)
        $stmt = $conn->prepare("DELETE FROM DanhMuc
                                WHERE MaDanhMuc = ?
                                  AND NOT EXISTS (SELECT 1 FROM Sach WHERE MaDanhMuc = ?)
                                  AND NOT EXISTS (SELECT 1 FROM KhuyenMai WHERE MaDanhMuc = ?)");
        $stmt->bind_param("iii", $ma, $ma, $ma);
        $stmt->execute();
        $_SESSION['qd_tb'] = $stmt->affected_rows === 1
            ? ['ok', 'Đã xóa danh mục.']
            : ['loi', 'Không thể xóa: danh mục còn sách hoặc còn khuyến mãi. Hãy dùng nút Ẩn.'];
    }
    header("Location: " . $_SERVER['REQUEST_URI']);  // quay lại đúng trang (giữ cả ô tìm kiếm)
    exit();
}
// Thông báo kết quả của lần thao tác trước (chỉ hiện một lần).
$tb = $_SESSION['qd_tb'] ?? null;
unset($_SESSION['qd_tb']);

/* 2. Bộ lọc: tìm theo tên + trạng thái */
$q  = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$tt = in_array($_GET['tt'] ?? '', ['hien thi', 'an'], true) ? $_GET['tt'] : '';

/* 3. Lấy danh sách danh mục (kèm số sách và số khuyến mãi đang dùng) */
$like = '%' . addcslashes($q, '%_\\') . '%';
$stmt = $conn->prepare(
    "SELECT d.MaDanhMuc, d.TenDanhMuc, d.MoTa, d.TrangThai,
            (SELECT COUNT(*) FROM Sach s WHERE s.MaDanhMuc = d.MaDanhMuc) AS SoSach,
            (SELECT COUNT(*) FROM KhuyenMai k WHERE k.MaDanhMuc = d.MaDanhMuc) AS SoKM
       FROM DanhMuc d
      WHERE (? = '' OR d.TenDanhMuc LIKE ?)
        AND (? = '' OR d.TrangThai = ?)
      ORDER BY d.TrangThai ASC, d.TenDanhMuc ASC");
$stmt->bind_param("ssss", $q, $like, $tt, $tt);
$stmt->execute();
$dsDanhMuc = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/quan-ly-danh-muc.css">

<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <div>
            <h1 class="qd-title">Quản lý danh mục</h1>
            <p class="qd-sub">Thêm, sửa, ẩn hoặc hiện các thể loại sách của cửa hàng</p>
        </div>

        <?php if ($tb): ?>
            <div class="qd-tb qd-tb-<?= e($tb[0]) ?>" role="status"><?= e($tb[1]) ?></div>
        <?php endif; ?>

        <!-- Thêm danh mục mới -->
        <section class="qd-panel">
            <h2 class="qd-h2">Thêm danh mục mới</h2>
            <form method="post" class="qd-them">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                <input type="hidden" name="hanh_dong" value="them">
                <label>Tên danh mục *
                    <input type="text" name="ten" minlength="2" maxlength="100" required>
                </label>
                <label>Mô tả
                    <input type="text" name="mo_ta" maxlength="500">
                </label>
                <button type="submit" class="qd-btn">+ Thêm</button>
            </form>
        </section>

        <!-- Tìm kiếm + lọc trạng thái -->
        <form class="qd-loc" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên danh mục..." aria-label="Tìm danh mục">
            <select name="tt" aria-label="Trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="hien thi"<?= $tt === 'hien thi' ? ' selected' : '' ?>>Đang hiển thị</option>
                <option value="an"<?= $tt === 'an' ? ' selected' : '' ?>>Đang ẩn</option>
            </select>
            <button type="submit" class="qd-btn">Tìm</button>
            <?php if ($q !== '' || $tt !== ''): ?>
                <a class="qd-xoa-loc" href="<?= BASE_URL ?>admin/quan-ly-danh-muc.php">Xóa bộ lọc</a>
            <?php endif; ?>
        </form>

        <!-- Bảng danh mục -->
        <section class="qd-panel">
            <p class="qd-dem">Có <b><?= count($dsDanhMuc) ?></b> danh mục</p>

            <?php if (!$dsDanhMuc): ?>
                <p class="qd-empty">Không có danh mục nào phù hợp.</p>
            <?php else: ?>
                <div class="qd-cuon">
                    <table class="qd-table">
                        <thead>
                            <tr>
                                <th scope="col">Tên danh mục</th>
                                <th scope="col">Mô tả</th>
                                <th scope="col" class="r">Số sách</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="r">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dsDanhMuc as $d): $dangAn = $d['TrangThai'] === 'an'; ?>
                                <tr>
                                    <td><b><?= e($d['TenDanhMuc']) ?></b></td>
                                    <td class="qd-mota"><?= e($d['MoTa'] ?: '—') ?></td>
                                    <td class="r"><?= (int) $d['SoSach'] ?></td>
                                    <td><span class="qd-nhan <?= $dangAn ? 'an' : 'ok' ?>"><?= $dangAn ? 'Đang ẩn' : 'Hiển thị' ?></span></td>
                                    <td class="r">
                                        <div class="qd-hanhdong">
                                            <!-- Sửa: bấm ra form -->
                                            <details class="qd-sua">
                                                <summary class="qd-btn-nho">Sửa</summary>
                                                <form method="post" class="qd-form-sua">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="sua">
                                                    <input type="hidden" name="ma" value="<?= (int) $d['MaDanhMuc'] ?>">
                                                    <label>Tên danh mục *
                                                        <input type="text" name="ten" value="<?= e($d['TenDanhMuc']) ?>" minlength="2" maxlength="100" required>
                                                    </label>
                                                    <label>Mô tả
                                                        <input type="text" name="mo_ta" value="<?= e($d['MoTa']) ?>" maxlength="500">
                                                    </label>
                                                    <button type="submit" class="qd-btn-nho qd-dac">Lưu</button>
                                                </form>
                                            </details>

                                            <!-- Ẩn / Hiện -->
                                            <form method="post" class="qd-inline">
                                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                                                <input type="hidden" name="hanh_dong" value="doi_tt">
                                                <input type="hidden" name="ma" value="<?= (int) $d['MaDanhMuc'] ?>">
                                                <button type="submit" class="qd-btn-nho"><?= $dangAn ? 'Hiện' : 'Ẩn' ?></button>
                                            </form>

                                            <!-- Xóa: chỉ hiện khi danh mục trống (không sách, không khuyến mãi) -->
                                            <?php if ((int) $d['SoSach'] === 0 && (int) $d['SoKM'] === 0): ?>
                                                <form method="post" class="qd-inline" onsubmit="return confirm('Xóa vĩnh viễn danh mục này?');">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_qd']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="xoa">
                                                    <input type="hidden" name="ma" value="<?= (int) $d['MaDanhMuc'] ?>">
                                                    <button type="submit" class="qd-btn-nho qd-do">Xóa</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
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