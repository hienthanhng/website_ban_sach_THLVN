<?php
// GIAO DIỆN chi tiết sách. Mở bằng: customer/chi-tiet-sach.php?id=MaSach
// Xử lý dữ liệu: customer/xu-ly-chi-tiet-sach.php   |   CSS riêng: css/chi-tiet-sach.css
require_once __DIR__ . "/xu-ly-chi-tiet-sach.php";
include __DIR__ . "/../layout/header.php";

/** Vẽ dãy sao: 4 -> ★★★★☆ */
function veSao(float $diem): string
{
    $day = (int)round($diem);
    return str_repeat('★', $day) . str_repeat('☆', 5 - $day);
}
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/chi-tiet-sach.css">

<div class="layout">
    <?php include __DIR__ . "/../layout/sidebar.php"; ?>

    <main class="main">
        <div class="ct-page">

        <?php if (!$sach): ?>
            <div class="ct-notfound">
                <h1>Không tìm thấy sách</h1>
                <p>Cuốn sách này không tồn tại hoặc hiện chưa được bán.</p>
                <a class="ct-btn" href="<?= BASE_URL ?>trangchu.php">← Về trang chủ</a>
            </div>
        <?php else: ?>

            <nav class="ct-crumb" aria-label="Đường dẫn">
                <a href="<?= BASE_URL ?>trangchu.php">Trang chủ</a> ›
                <a href="<?= BASE_URL ?>customer/tim-kiem.php?the_loai=<?= (int)$sach['MaDanhMuc'] ?>"><?= e($sach['TenDanhMuc']) ?></a> ›
                <span><?= e($sach['TenSach']) ?></span>
            </nav>

            <?php if ($thongBao): ?>
                <div class="ct-alert <?= $thongBao[0] ? 'ok' : 'err' ?>" role="status"><?= e($thongBao[1]) ?></div>
            <?php endif; ?>

            <!-- ===== Thông tin chính ===== -->
            <section class="ct-main">
                <div class="ct-cover">
                    <span class="ct-cover-icon" aria-hidden="true">📖</span>
                    <?php if (!empty($sach['AnhBia'])): ?>
                        <img src="<?= e(BASE_URL . $sach['AnhBia']) ?>" alt="Bìa sách <?= e($sach['TenSach']) ?>" onerror="this.remove()">
                    <?php endif; ?>
                </div>

                <div class="ct-info">
                    <h1><?= e($sach['TenSach']) ?></h1>

                    <?php if ($thongKe['tong']): ?>
                        <p class="ct-rating">
                            <span class="ct-stars"><?= veSao($thongKe['trungBinh']) ?></span>
                            <b><?= e($thongKe['trungBinh']) ?></b>
                            <a href="#danh-gia"><?= (int)$thongKe['tong'] ?> đánh giá</a>
                        </p>
                    <?php else: ?>
                        <p class="ct-rating muted">Chưa có đánh giá</p>
                    <?php endif; ?>

                    <p class="ct-price"><?= dinhDangTien($sach['GiaBan']) ?></p>

                    <dl class="ct-meta">
                        <dt>Tác giả</dt>         <dd><?= e($sach['TacGia'] ?: 'Chưa rõ') ?></dd>
                        <dt>Nhà xuất bản</dt>    <dd><?= e($sach['NhaXuatBan'] ?: 'Chưa rõ') ?></dd>
                        <dt>Năm xuất bản</dt>    <dd><?= $sach['NamXuatBan'] ? (int)$sach['NamXuatBan'] : 'Chưa rõ' ?></dd>
                        <dt>Thể loại</dt>        <dd><?= e($sach['TenDanhMuc']) ?></dd>
                        <dt>ISBN</dt>            <dd><?= e($sach['ISBN'] ?: '—') ?></dd>
                        <dt>Tình trạng</dt>
                        <dd>
                            <?php if ($conHang): ?>
                                <span class="ct-stock con">Còn hàng</span> <small>(còn <?= $tonKho ?> cuốn)</small>
                            <?php else: ?>
                                <span class="ct-stock het">Hết hàng</span>
                            <?php endif; ?>
                        </dd>
                    </dl>

                    <!-- Mua hàng: tùy theo trạng thái đăng nhập và tồn kho -->
                    <div class="ct-buy">
                    <?php if (!$conHang): ?>
                        <button class="ct-btn" type="button" disabled>Hết hàng, không thể đặt</button>
                    <?php elseif (!$daDangNhap): ?>
                        <a class="ct-btn" href="<?= BASE_URL ?>both/login.php">Đăng nhập để mua sách</a>
                    <?php elseif (!$laKhachHang): ?>
                        <p class="muted">Tài khoản nhân viên, quản trị viên không đặt mua được.</p>
                    <?php else: ?>
                        <form method="post" class="ct-form">
                            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                            <label for="so_luong">Số lượng</label>
                            <input type="number" id="so_luong" name="so_luong" value="1" min="1"
                                   max="<?= min($tonKho, SO_LUONG_TOI_DA_MOI_LAN) ?>" required>
                            <button class="ct-btn" type="submit">🛒 Thêm vào giỏ hàng</button>
                        </form>
                    <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- ===== Mô tả ===== -->
            <section class="ct-block">
                <h2>Mô tả sách</h2>
                <?php if (trim((string)$sach['MoTa']) !== ''): ?>
                    <p class="ct-desc"><?= nl2br(e($sach['MoTa'])) ?></p>
                <?php else: ?>
                    <p class="muted">Chưa có mô tả cho cuốn sách này.</p>
                <?php endif; ?>
            </section>

            <!-- ===== Đánh giá và bình luận ===== -->
            <section class="ct-block" id="danh-gia">
                <h2>Đánh giá và bình luận</h2>

                <?php if ($thongKe['tong']): ?>
                    <div class="ct-summary">
                        <div class="ct-score">
                            <strong><?= e($thongKe['trungBinh']) ?></strong>
                            <span class="ct-stars"><?= veSao($thongKe['trungBinh']) ?></span>
                            <small><?= (int)$thongKe['tong'] ?> đánh giá</small>
                        </div>
                        <ul class="ct-bars">
                            <?php foreach ($thongKe['theoSao'] as $sao => $luot): ?>
                                <li>
                                    <span><?= $sao ?> ★</span>
                                    <div class="ct-bar"><i style="width:<?= round($luot / $thongKe['tong'] * 100) ?>%"></i></div>
                                    <span class="ct-count"><?= (int)$luot ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <ul class="ct-reviews">
                        <?php foreach ($dsDanhGia as $g): ?>
                            <li>
                                <div class="ct-rv-head">
                                    <b><?= e($g['HoTen']) ?></b>
                                    <span class="ct-stars"><?= veSao((float)$g['SoSao']) ?></span>
                                    <time><?= e(date('d/m/Y', strtotime($g['NgayDanhGia']))) ?></time>
                                </div>
                                <?php if (trim((string)$g['NoiDung']) !== ''): ?>
                                    <p><?= nl2br(e($g['NoiDung'])) ?></p>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="muted">Chưa có đánh giá nào. Khách hàng đã mua sách có thể đánh giá sau khi nhận hàng.</p>
                <?php endif; ?>
            </section>

            <!-- ===== Sách cùng thể loại ===== -->
            <?php if ($lienQuan): ?>
            <section class="ct-block">
                <h2>Sách cùng thể loại</h2>
                <div class="ct-related">
                    <?php foreach ($lienQuan as $r): ?>
                        <a class="ct-rel-card" href="<?= BASE_URL ?>customer/chi-tiet-sach.php?id=<?= (int)$r['MaSach'] ?>">
                            <h3><?= e($r['TenSach']) ?></h3>
                            <p><?= e($r['TacGia']) ?></p>
                            <strong><?= dinhDangTien($r['GiaBan']) ?></strong>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

        <?php endif; ?>
        </div>
    </main>
</div>

<?php include __DIR__ . "/../layout/footer.php"; ?>