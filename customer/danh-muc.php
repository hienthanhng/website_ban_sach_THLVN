
<?php
// Trang danh mục dành cho khách hàng
include("../layout/header.php");

// =====================================
// 1. LẤY DANH SÁCH DANH MỤC VÀ SỐ LƯỢNG SÁCH
// =====================================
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

// =====================================
// 2. BIỂU TƯỢNG DANH MỤC
// =====================================
$icons = [
    'Công nghệ thông tin' => '💻',
    'Văn học' => '📚',
    'Kinh tế - Quản trị' => '📈',
    'Kỹ năng sống' => '🌱',
    'Ngoại ngữ' => '🌍',
    'Giáo dục - Học tập' => '🎓',
    'Khoa học - Kỹ thuật' => '🔬',
    'Y học - Sức khỏe' => '🩺'
];
?>

<!-- CSS DANH MỤC -->
<link rel="stylesheet"
      href="<?= BASE_URL ?>css/danh-muc.css?v=2">

<div class="layout">

    <?php include("../layout/sidebar.php"); ?>

    <main class="main">

        <div class="dm-page">

            <!-- BANNER -->
            <div class="dm-banner">

                <div>
                    <span>NHÀ SÁCH TRỰC TUYẾN</span>

                    <h1>Danh mục sách</h1>

                    <p>
                        Khám phá những cuốn sách theo thể loại yêu thích của bạn.
                    </p>
                </div>

                <div class="dm-banner-icon">📚</div>

            </div>


            <!-- NỘI DUNG DANH MỤC -->
            <section class="dm-content">

                <div class="dm-heading">

                    <div>
                        <h2>Khám phá theo thể loại</h2>

                        <p>
                            Lựa chọn danh mục để tìm kiếm sách.
                        </p>
                    </div>

                    <?php if ($result): ?>
                        <span class="dm-total">
                            <?= $result->num_rows ?> danh mục
                        </span>
                    <?php endif; ?>

                </div>


                <!-- DANH SÁCH CÁC DANH MỤC -->
                <div class="dm-grid">

                    <?php if ($result && $result->num_rows > 0): ?>

                        <?php while ($dm = $result->fetch_assoc()): ?>

                            <div class="dm-card">

                                <!-- BIỂU TƯỢNG -->
                                <div class="dm-card-icon">
                                    <?= $icons[$dm['TenDanhMuc']] ?? '📖' ?>
                                </div>


                                <!-- TÊN DANH MỤC -->
                                <h3>
                                    <?= e($dm['TenDanhMuc']) ?>
                                </h3>


                                <!-- MÔ TẢ -->
                                <p class="dm-description">
                                    <?= e(
                                        $dm['MoTa']
                                        ?: 'Khám phá những cuốn sách thuộc thể loại này.'
                                    ) ?>
                                </p>


                                <!-- SỐ LƯỢNG VÀ NÚT CHỨC NĂNG -->
                                <div class="dm-card-bottom">

                                    <span class="dm-book-count">
                                        <?= (int)$dm['SoLuongSach'] ?> cuốn sách
                                    </span>

                                    <div class="dm-card-actions">

                                        <button
                                            type="button"
                                            class="dm-btn-favorite"
                                            onclick="
                                                this.classList.toggle('active');
                                                const icon = this.querySelector('.heart-icon');
                                                icon.textContent = this.classList.contains('active') ? '♥' : '♡';
                                                this.setAttribute('aria-pressed', this.classList.contains('active'));
                                            "
                                            aria-pressed="false"
                                        >
                                            <span class="heart-icon">♡</span>
                                            Yêu thích
                                        </button>


                                        <a
                                            class="dm-btn-view"
                                            href="<?= BASE_URL ?>customer/tim-kiem.php?the_loai=<?= (int)$dm['MaDanhMuc'] ?>"
                                        >
                                            Xem sách
                                        </a>

                                    </div>

                                </div>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="dm-empty">
                            <span>📚</span>
                            <h3>Chưa có danh mục sách</h3>
                            <p>Hiện chưa có danh mục nào được hiển thị.</p>
                        </div>

                    <?php endif; ?>

                </div>

            </section>

        </div>

    </main>

</div>

<?php include("../layout/footer.php"); ?>
