<?php
// Trang khách ghé thăm xem được -> KHÔNG gọi checkSession().
include("../layout/header.php");

// Lấy danh sách danh mục và số lượng sách trong từng danh mục
$sql = "SELECT 
            d.MaDanhMuc,
            d.TenDanhMuc,
            d.MoTa,
            COUNT(s.MaSach) AS SoLuongSach
        FROM DanhMuc d
        LEFT JOIN Sach s
            ON d.MaDanhMuc = s.MaDanhMuc
            AND s.TrangThai = 'dang ban'
            AND s.TrangThaiDuyet = 'da duyet'
        WHERE d.TrangThai = 'hien thi'
        GROUP BY d.MaDanhMuc, d.TenDanhMuc, d.MoTa
        ORDER BY d.TenDanhMuc ASC";

$result = $conn->query($sql);
?>

<link rel="stylesheet" href="<?= BASE_URL ?>css/danh-muc.css">

<?php
$breadcrumb = [
    ['Trang chủ', 'trangchu.php'],
    ['Danh mục', null],
];
?>
<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <?php include("../layout/breadcrumb.php"); ?>
        <div class="dm-page">

            <div class="dm-banner">
                <div>
                    <span>NHÀ SÁCH TRỰC TUYẾN</span>
                    <h1>Danh mục sách</h1>
                    <p>Khám phá những cuốn sách theo thể loại yêu thích của bạn.</p>
                </div>
                <div class="dm-banner-icon">📚</div>
            </div>

            <section class="dm-content">
                <div class="dm-heading">
                    <div>
                        <h2>Khám phá theo thể loại</h2>
                        <p>Lựa chọn danh mục để tìm kiếm sách.</p>
                    </div>

                    <?php if ($result): ?>
                        <span class="dm-total">
                            <?= $result->num_rows ?> danh mục
                        </span>
                    <?php endif; ?>
                </div>

                <div class="dm-grid">
                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($dm = $result->fetch_assoc()): ?>
                            <a class="dm-card"
                               href="<?= BASE_URL ?>customer/tim-kiem.php?the_loai=<?= (int)$dm['MaDanhMuc'] ?>">
                                <div class="dm-card-icon">📖</div>

                                <h3><?= e($dm['TenDanhMuc']) ?></h3>

                                <p class="dm-description">
                                    <?= e($dm['MoTa'] ?: 'Khám phá những cuốn sách thuộc thể loại này.') ?>
                                </p>

                                <div class="dm-card-bottom">
                                    <span><?= (int)$dm['SoLuongSach'] ?> cuốn sách</span>
                                    <span class="dm-arrow">→</span>
                                </div>
                            </a>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <p>Hiện chưa có danh mục sách nào.</p>
                    <?php endif; ?>
                </div>
            </section>

        </div>
    </main>
</div>

<?php include("../layout/footer.php"); ?>
