<?php
// Trang chủ cho khách ghé thăm và khách hàng.
// Gồm: banner, danh mục, sách mới, sách được đánh giá cao, ưu đãi đang chạy.
// Liên hệ nằm ở footer (chỉ trang này bật: $footerLienHe = true).
include __DIR__ . "/layout/header.php";

// Chỉ lấy sách đã duyệt và đang bán (giống trang tìm kiếm)
const SACH_HIEN_THI = "s.TrangThai = 'dang ban' AND s.TrangThaiDuyet = 'da duyet'";

// 1. Danh mục đang hiển thị + số sách
$dsDanhMuc = $conn->query(
    "SELECT d.MaDanhMuc, d.TenDanhMuc, COUNT(s.MaSach) AS SoSach
     FROM DanhMuc d
     LEFT JOIN Sach s ON s.MaDanhMuc = d.MaDanhMuc AND " . SACH_HIEN_THI . "
     WHERE d.TrangThai = 'hien thi'
     GROUP BY d.MaDanhMuc, d.TenDanhMuc
     ORDER BY d.TenDanhMuc ASC
     LIMIT 8"
);

// 2. Sách mới nhất
$sachMoi = $conn->query(
    "SELECT s.MaSach, s.TenSach, s.TacGia, s.GiaBan, s.AnhBia, s.SoLuongTon
     FROM Sach s
     WHERE " . SACH_HIEN_THI . "
     ORDER BY s.NgayTao DESC, s.MaSach DESC
     LIMIT 8"
);

// 3. Sách được đánh giá cao (chỉ sách đã có đánh giá)
$sachHay = $conn->query(
    "SELECT s.MaSach, s.TenSach, s.TacGia, s.GiaBan, s.AnhBia, s.SoLuongTon,
            AVG(g.SoSao) AS DiemTB, COUNT(g.MaDanhGia) AS SoDanhGia
     FROM Sach s
     JOIN DanhGia g ON g.MaSach = s.MaSach
     WHERE " . SACH_HIEN_THI . "
     GROUP BY s.MaSach, s.TenSach, s.TacGia, s.GiaBan, s.AnhBia, s.SoLuongTon
     ORDER BY DiemTB DESC, SoDanhGia DESC
     LIMIT 4"
);

// 4. Mã giảm giá đang chạy
$dsKhuyenMai = $conn->query(
    "SELECT k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.DonToiThieu, k.NgayKetThuc, d.TenDanhMuc
     FROM KhuyenMai k
     LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
     WHERE k.TrangThai = 'con hieu luc'
       AND k.SoLuong > 0
       AND NOW() BETWEEN k.NgayBatDau AND k.NgayKetThuc
     ORDER BY k.NgayKetThuc ASC
     LIMIT 3"
);

// 5. Banner: tối đa 3 ảnh trong thư mục uploads/banners/ (xếp theo tên file: banner-1, banner-2, ...)
//    Không có ảnh nào -> hiện banner chữ mặc định.
const SO_BANNER_TOI_DA = 3;
$dsBanner = [];
foreach (glob(__DIR__ . '/uploads/banners/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $f) {
    $dsBanner[] = basename($f);
}
sort($dsBanner, SORT_NATURAL | SORT_FLAG_CASE);
$dsBanner = array_slice($dsBanner, 0, SO_BANNER_TOI_DA);

// Vẽ 1 thẻ sách
function veTheSach(array $s, bool $coDiem = false): void
{
    $conHang = (int)$s['SoLuongTon'] > 0;
    ?>
    <a class="tc-book" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=<?= (int)$s['MaSach'] ?>">
        <div class="tc-cover">
            <?php if (!empty($s['AnhBia'])): ?>
                <img src="<?= BASE_URL . e($s['AnhBia']) ?>" alt="<?= e($s['TenSach']) ?>" loading="lazy"
                     onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'tc-noimg',textContent:'📖'}))">
            <?php else: ?>
                <span class="tc-noimg">📖</span>
            <?php endif; ?>
        </div>
        <h3><?= e($s['TenSach']) ?></h3>
        <p class="tc-author"><?= e($s['TacGia'] ?: 'Đang cập nhật') ?></p>
        <?php if ($coDiem): ?>
            <p class="tc-rate">★ <?= number_format((float)$s['DiemTB'], 1) ?> <small>(<?= (int)$s['SoDanhGia'] ?> đánh giá)</small></p>
        <?php endif; ?>
        <div class="tc-bottom">
            <strong><?= dinhDangTien($s['GiaBan']) ?></strong>
            <span class="tc-stock <?= $conHang ? 'in' : 'out' ?>"><?= $conHang ? 'Còn hàng' : 'Hết hàng' ?></span>
        </div>
    </a>
    <?php
}

// Chuỗi mô tả mức giảm: "Giảm 10%" / "Giảm 20.000 đ"
function moTaGiam(array $k): string
{
    return $k['LoaiGiam'] === 'phan tram'
        ? 'Giảm ' . rtrim(rtrim(number_format((float)$k['GiaTriGiam'], 2, ',', '.'), '0'), ',') . '%'
        : 'Giảm ' . dinhDangTien($k['GiaTriGiam']);
}
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/trang-chu.css">

<div class="layout">
    <?php include __DIR__ . "/layout/sidebar.php"; ?>

    <main class="main">
        <div class="tc-page">

            <!-- Banner -->
            <?php if ($dsBanner): ?>
            <section class="tc-hero tc-hero--slider" id="tc-slider" aria-label="Banner" aria-roledescription="carousel">
                <div class="tc-slides">
                    <?php foreach ($dsBanner as $i => $tenFile): ?>
                        <img class="tc-slide<?= $i === 0 ? ' active' : '' ?>"
                             src="<?= BASE_URL ?>uploads/banners/<?= e(rawurlencode($tenFile)) ?>?v=<?= (int)@filemtime(__DIR__ . '/uploads/banners/' . $tenFile) ?>"
                             alt="Banner <?= $i + 1 ?>"<?= $i > 0 ? ' loading="lazy"' : '' ?>>
                    <?php endforeach; ?>
                </div>
                <?php if (count($dsBanner) > 1): ?>
                    <button type="button" class="tc-arrow prev" aria-label="Banner trước">‹</button>
                    <button type="button" class="tc-arrow next" aria-label="Banner sau">›</button>
                    <div class="tc-dots">
                        <?php foreach ($dsBanner as $i => $_): ?>
                            <button type="button" class="tc-dot<?= $i === 0 ? ' active' : '' ?>" aria-label="Chuyển tới banner <?= $i + 1 ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
            <?php else: ?>
            <section class="tc-hero">
                <div>
                    <span>NHÀ SÁCH TRỰC TUYẾN</span>
                    <h1>Chào mừng bạn đến với <?= e(APP_NAME) ?></h1>
                    <p>Tìm sách theo tên, tác giả hay thể loại, đặt mua và theo dõi đơn hàng ngay trên website.</p>
                    <div class="tc-hero-btns">
                        <a class="tc-btn solid" href="<?= BASE_URL ?>customer/tim-kiem.php">Xem tất cả sách</a>
                        <?php if (!$daDangNhap): ?>
                            <a class="tc-btn ghost" href="<?= BASE_URL ?>both/signup.php">Đăng ký ngay</a>
                        <?php else: ?>
                            <a class="tc-btn ghost" href="<?= BASE_URL ?>customer/danh-muc.php">Duyệt theo danh mục</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="tc-hero-icon" aria-hidden="true">📚</div>
            </section>
            <?php endif; ?>

            <!-- Danh mục -->
            <?php if ($dsDanhMuc && $dsDanhMuc->num_rows > 0): ?>
            <section class="tc-section">
                <div class="tc-head">
                    <h2>Danh mục sách</h2>
                    <a href="<?= BASE_URL ?>customer/danh-muc.php">Xem tất cả →</a>
                </div>
                <div class="tc-chips">
                    <?php while ($dm = $dsDanhMuc->fetch_assoc()): ?>
                        <a class="tc-chip" href="<?= BASE_URL ?>customer/tim-kiem.php?the_loai=<?= (int)$dm['MaDanhMuc'] ?>">
                            <?= e($dm['TenDanhMuc']) ?> <small><?= (int)$dm['SoSach'] ?></small>
                        </a>
                    <?php endwhile; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Sách mới -->
            <section class="tc-section">
                <div class="tc-head">
                    <h2>Sách mới</h2>
                    <a href="<?= BASE_URL ?>customer/tim-kiem.php">Xem tất cả →</a>
                </div>
                <?php if ($sachMoi && $sachMoi->num_rows > 0): ?>
                    <div class="tc-grid">
                        <?php while ($s = $sachMoi->fetch_assoc()) veTheSach($s); ?>
                    </div>
                <?php else: ?>
                    <p class="tc-empty">Hiện chưa có sách nào đang bán.</p>
                <?php endif; ?>
            </section>

            <!-- Được đánh giá cao -->
            <?php if ($sachHay && $sachHay->num_rows > 0): ?>
            <section class="tc-section">
                <div class="tc-head">
                    <h2>Được đánh giá cao</h2>
                </div>
                <div class="tc-grid">
                    <?php while ($s = $sachHay->fetch_assoc()) veTheSach($s, true); ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Ưu đãi -->
            <?php if ($dsKhuyenMai && $dsKhuyenMai->num_rows > 0): ?>
            <section class="tc-section">
                <div class="tc-head">
                    <h2>Ưu đãi đang diễn ra</h2>
                </div>
                <div class="tc-promos">
                    <?php while ($k = $dsKhuyenMai->fetch_assoc()): ?>
                        <div class="tc-promo">
                            <strong><?= e(moTaGiam($k)) ?></strong>
                            <span class="tc-code"><?= e($k['MaCode']) ?></span>
                            <p>
                                <?= (float)$k['DonToiThieu'] > 0 ? 'Đơn từ ' . dinhDangTien($k['DonToiThieu']) : 'Không yêu cầu đơn tối thiểu' ?>
                                <?= $k['TenDanhMuc'] ? ' · Thể loại ' . e($k['TenDanhMuc']) : '' ?>
                                <br>Hết hạn: <?= e(date('d/m/Y', strtotime($k['NgayKetThuc']))) ?>
                            </p>
                        </div>
                    <?php endwhile; ?>
                </div>
            </section>
            <?php endif; ?>

        </div>
    </main>
</div>

<?php
$footerLienHe = true;   // chỉ trang chủ hiện khối Liên hệ ở footer
if ($dsBanner && count($dsBanner) > 1) {
    echo '<script src="' . BASE_URL . 'assets/js/trang-chu.js"></script>';
}
include __DIR__ . "/layout/footer.php";
