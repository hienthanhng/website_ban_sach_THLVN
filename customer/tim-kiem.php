
<?php
include("../layout/header.php");

// Lấy từ khóa và mã danh mục từ URL
$tuKhoa = trim($_GET['q'] ?? '');
$maDanhMuc = (int)($_GET['the_loai'] ?? 0);

// Truy vấn sách đang bán và đã được duyệt
$sql = "SELECT MaSach, TenSach, TacGia, GiaBan, AnhBia, SoLuongTon
        FROM Sach
        WHERE TrangThai = 'dang ban'
        AND TrangThaiDuyet = 'da duyet'
        AND (? = '' OR TenSach LIKE ? OR TacGia LIKE ?)
        AND (? = 0 OR MaDanhMuc = ?)
        ORDER BY TenSach ASC";

$stmt = $conn->prepare($sql);

$tuKhoaLike = "%" . $tuKhoa . "%";

$stmt->bind_param(
    "sssii",
    $tuKhoa,
    $tuKhoaLike,
    $tuKhoaLike,
    $maDanhMuc,
    $maDanhMuc
);

$stmt->execute();
$result = $stmt->get_result();
?>

<link rel="stylesheet" href="<?= BASE_URL ?>css/danh-muc.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <div class="dm-page">

            <div class="dm-banner">
                <div>
                    <span>NHÀ SÁCH TRỰC TUYẾN</span>
                    <h1>Danh sách sách</h1>
                    <p>Khám phá những cuốn sách phù hợp với bạn.</p>
                </div>
                <div class="dm-banner-icon">📚</div>
            </div>

            <section class="dm-content">
                <div class="dm-heading">
                    <div>
                        <h2>Kết quả tìm kiếm</h2>
                        <p>
                            Tìm thấy <?= $result->num_rows ?> cuốn sách.
                        </p>
                    </div>
                </div>

                <div class="dm-grid">
                    <?php if ($result->num_rows > 0): ?>

                        <?php while ($sach = $result->fetch_assoc()): ?>
                            <div class="dm-card">

                                <?php if (!empty($sach['AnhBia'])): ?>
                                    <img
                                        src="<?= BASE_URL . e($sach['AnhBia']) ?>"
                                        alt="<?= e($sach['TenSach']) ?>"
                                        style="width:100%;height:190px;object-fit:contain;"
                                    >
                                <?php else: ?>
                                    <div class="dm-card-icon">📖</div>
                                <?php endif; ?>

                                <h3><?= e($sach['TenSach']) ?></h3>

                                <p class="dm-description">
                                    Tác giả: <?= e($sach['TacGia']) ?>
                                    <br>
                                    Giá: <?= number_format($sach['GiaBan'], 0, ',', '.') ?>đ
                                    <br>
                                    <?= (int)$sach['SoLuongTon'] > 0
                                        ? 'Còn hàng'
                                        : 'Hết hàng' ?>
                                </p>

                            </div>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <p>Không tìm thấy sách phù hợp.</p>
                    <?php endif; ?>
                </div>
            </section>

        </div>
    </main>
</div>

<?php
$stmt->close();
include("../layout/footer.php");
?>
