
<?php
// ==========================================
// 1. KẾT NỐI VÀ HIỂN THỊ HEADER
// ==========================================
include("../layout/header.php");

// Hàm bảo vệ dữ liệu hiển thị
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// ==========================================
// 2. LẤY DỮ LIỆU TỪ FORM TÌM KIẾM
// ==========================================
$tuKhoa = trim($_GET['q'] ?? '');
$maDanhMuc = (int)($_GET['the_loai'] ?? 0);
$tacGia = trim($_GET['tac_gia'] ?? '');
$nhaXuatBan = trim($_GET['nxb'] ?? '');
$giaTu = trim($_GET['gia_tu'] ?? '');
$giaDen = trim($_GET['gia_den'] ?? '');

$tuKhoaLike = '%' . $tuKhoa . '%';

$giaTuSo = ($giaTu !== '') ? (float)$giaTu : 0;
$giaDenSo = ($giaDen !== '') ? (float)$giaDen : 0;

// ==========================================
// 3. LẤY DANH SÁCH DANH MỤC
// ==========================================
$sqlDanhMuc = "
    SELECT MaDanhMuc, TenDanhMuc
    FROM DanhMuc
    WHERE TrangThai = 'hien thi'
    ORDER BY TenDanhMuc ASC
";

$resultDanhMuc = $conn->query($sqlDanhMuc);

// ==========================================
// 4. LẤY DANH SÁCH TÁC GIẢ
// ==========================================
$sqlTacGia = "
    SELECT DISTINCT TacGia
    FROM Sach
    WHERE TacGia IS NOT NULL
      AND TacGia <> ''
      AND TrangThai = 'dang ban'
      AND TrangThaiDuyet = 'da duyet'
    ORDER BY TacGia ASC
";

$resultTacGia = $conn->query($sqlTacGia);

// ==========================================
// 5. LẤY DANH SÁCH NHÀ XUẤT BẢN
// ==========================================
$sqlNXB = "
    SELECT DISTINCT NhaXuatBan
    FROM Sach
    WHERE NhaXuatBan IS NOT NULL
      AND NhaXuatBan <> ''
      AND TrangThai = 'dang ban'
      AND TrangThaiDuyet = 'da duyet'
    ORDER BY NhaXuatBan ASC
";

$resultNXB = $conn->query($sqlNXB);

// ==========================================
// 6. TRUY VẤN TÌM KIẾM VÀ LỌC SÁCH
// ==========================================
$sql = "
    SELECT
        MaSach,
        TenSach,
        TacGia,
        NhaXuatBan,
        GiaBan,
        AnhBia,
        SoLuongTon
    FROM Sach
    WHERE TrangThai = 'dang ban'
      AND TrangThaiDuyet = 'da duyet'

      AND (
            ? = ''
            OR TenSach LIKE ?
            OR TacGia LIKE ?
      )

      AND (
            ? = 0
            OR MaDanhMuc = ?
      )

      AND (
            ? = ''
            OR TacGia = ?
      )

      AND (
            ? = ''
            OR NhaXuatBan = ?
      )

      AND (
            ? = ''
            OR GiaBan >= ?
      )

      AND (
            ? = ''
            OR GiaBan <= ?
      )

    ORDER BY TenSach ASC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Lỗi chuẩn bị câu truy vấn: " . e($conn->error));
}

// ==========================================
// 7. GẮN 13 BIẾN VÀO 13 DẤU ?
// ==========================================
$stmt->bind_param(
    "sssiisssssdsd",
    $tuKhoa,
    $tuKhoaLike,
    $tuKhoaLike,
    $maDanhMuc,
    $maDanhMuc,
    $tacGia,
    $tacGia,
    $nhaXuatBan,
    $nhaXuatBan,
    $giaTu,
    $giaTuSo,
    $giaDen,
    $giaDenSo
);

// ==========================================
// 8. THỰC HIỆN TRUY VẤN
// ==========================================
$stmt->execute();
$resultSach = $stmt->get_result();
?>

<link rel="stylesheet" href="<?= BASE_URL ?>css/danh-muc.css?v=6">

<div class="dm-page">

    <!-- TIÊU ĐỀ TRANG -->
    <div class="dm-banner">
        <h1>Tìm kiếm sách</h1>
        <p>Tìm cuốn sách yêu thích của bạn một cách nhanh chóng</p>
    </div>

    <!-- FORM TÌM KIẾM VÀ LỌC -->
    <div class="dm-filter">

        <form method="GET" action="tim-kiem.php">

            <!-- TÌM KIẾM THEO TÊN SÁCH HOẶC TÁC GIẢ -->
            <div class="dm-search">
                <input
                    type="text"
                    name="q"
                    placeholder="Nhập tên sách hoặc tác giả..."
                    value="<?= e($tuKhoa) ?>"
                >

                <button type="submit">
                    Tìm kiếm
                </button>
            </div>

            <!-- CÁC BỘ LỌC -->
            <div class="dm-filter-grid">

                <div class="dm-filter-group">
                    <label>Danh mục</label>

                    <select name="the_loai">
                        <option value="0">Tất cả danh mục</option>

                        <?php if ($resultDanhMuc): ?>
                            <?php while ($dm = $resultDanhMuc->fetch_assoc()): ?>
                                <option
                                    value="<?= (int)$dm['MaDanhMuc'] ?>"
                                    <?= ($maDanhMuc == $dm['MaDanhMuc']) ? 'selected' : '' ?>
                                >
                                    <?= e($dm['TenDanhMuc']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="dm-filter-group">
                    <label>Tác giả</label>

                    <select name="tac_gia">
                        <option value="">Tất cả tác giả</option>

                        <?php if ($resultTacGia): ?>
                            <?php while ($tg = $resultTacGia->fetch_assoc()): ?>
                                <option
                                    value="<?= e($tg['TacGia']) ?>"
                                    <?= ($tacGia === $tg['TacGia']) ? 'selected' : '' ?>
                                >
                                    <?= e($tg['TacGia']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="dm-filter-group">
                    <label>Nhà xuất bản</label>

                    <select name="nxb">
                        <option value="">Tất cả nhà xuất bản</option>

                        <?php if ($resultNXB): ?>
                            <?php while ($nxb = $resultNXB->fetch_assoc()): ?>
                                <option
                                    value="<?= e($nxb['NhaXuatBan']) ?>"
                                    <?= ($nhaXuatBan === $nxb['NhaXuatBan']) ? 'selected' : '' ?>
                                >
                                    <?= e($nxb['NhaXuatBan']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="dm-filter-group">
                    <label>Giá từ (VNĐ)</label>

                    <input
                        type="number"
                        name="gia_tu"
                        min="0"
                        placeholder="Giá thấp nhất"
                        value="<?= e($giaTu) ?>"
                    >
                </div>

                <div class="dm-filter-group">
                    <label>Giá đến (VNĐ)</label>

                    <input
                        type="number"
                        name="gia_den"
                        min="0"
                        placeholder="Giá cao nhất"
                        value="<?= e($giaDen) ?>"
                    >
                </div>

            </div>

            <!-- NÚT LỌC -->
            <div class="dm-filter-actions">
                <button type="submit" class="dm-btn-view">
                    Áp dụng bộ lọc
                </button>

                <a href="tim-kiem.php" class="dm-btn-reset">
                    Xóa bộ lọc
                </a>
            </div>

        </form>
    </div>

    <!-- KẾT QUẢ TÌM KIẾM -->
    <div class="dm-result">

        <h2>Kết quả tìm kiếm</h2>

        <p>
            Tìm thấy
            <strong><?= $resultSach->num_rows ?></strong>
            cuốn sách
        </p>

        <?php if ($resultSach->num_rows > 0): ?>

            <div class="dm-grid">

                <?php while ($sach = $resultSach->fetch_assoc()): ?>

                    <div class="dm-card">

                        <div class="dm-card-image">

                            <?php if (!empty($sach['AnhBia'])): ?>
                                <img
                                    src="<?= BASE_URL . e(ltrim($sach['AnhBia'], '/')) ?>"
                                    alt="<?= e($sach['TenSach']) ?>"
                                >
                            <?php else: ?>
                                <div class="dm-no-image">
                                    Chưa có ảnh bìa
                                </div>
                            <?php endif; ?>

                        </div>

                        <div class="dm-card-content">

                            <h3><?= e($sach['TenSach']) ?></h3>

                            <p>
                                <strong>Tác giả:</strong>
                                <?= e($sach['TacGia'] ?: 'Chưa cập nhật') ?>
                            </p>

                            <p>
                                <strong>Nhà xuất bản:</strong>
                                <?= e($sach['NhaXuatBan'] ?: 'Chưa cập nhật') ?>
                            </p>

                            <p class="dm-price">
                                <?= number_format((float)$sach['GiaBan'], 0, ',', '.') ?> đ
                            </p>

                            <?php if ((int)$sach['SoLuongTon'] > 0): ?>
                                <span class="dm-stock">
                                    Còn hàng
                                </span>
                            <?php else: ?>
                                <span class="dm-out-stock">
                                    Hết hàng
                                </span>
                            <?php endif; ?>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="dm-empty">
                <h3>Không tìm thấy sách</h3>
                <p>Không có cuốn sách nào phù hợp với thông tin tìm kiếm.</p>
                <a href="tim-kiem.php">Xem tất cả sách</a>
            </div>

        <?php endif; ?>

    </div>

</div>

<?php
// Đóng câu truy vấn
$stmt->close();

// Hiển thị footer
include("../layout/footer.php");
?>
