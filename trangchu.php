<?php
// GIAO DIỆN trang chủ cho khách ghé thăm và khách hàng.
// Xử lý dữ liệu: customer/xu-ly-trangchu.php   |   CSS riêng: css/trang-chu.css
require_once __DIR__ . "/customer/xu-ly-trangchu.php";
include __DIR__ . "/layout/header.php";

$sapXepHienTai = array_key_exists($tieuChi['sap_xep'], CtrlTimKiemLocSach::SAP_XEP) ? $tieuChi['sap_xep'] : 'moi';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/trang-chu.css">

<div class="layout">
    <?php include __DIR__ . "/layout/sidebar.php"; ?>

    <main class="main">
        <div class="tc-page">

            <section class="tc-banner">
                <div>
                    <span>NHÀ SÁCH TRỰC TUYẾN</span>
                    <h1>Chào mừng đến với <?= e(APP_NAME) ?></h1>
                    <p>Tìm cuốn sách phù hợp với bạn, đặt mua nhanh chóng.</p>
                </div>
                <div class="tc-banner-icon" aria-hidden="true">📚</div>
            </section>

            <!-- ===== Bộ lọc sách (UILocSach, UITimKiemSach) ===== -->
            <form class="tc-filter" method="get" action="<?= BASE_URL ?>trangchu.php">
                <input type="search" name="q" value="<?= e($tieuChi['q']) ?>"
                       placeholder="Tên sách, tác giả hoặc ISBN..." aria-label="Từ khóa">

                <select name="the_loai" aria-label="Thể loại">
                    <option value="">Thể loại</option>
                    <?php foreach ($tuyChon['theLoai'] as $dm): ?>
                        <option value="<?= (int)$dm['MaDanhMuc'] ?>"<?= $tieuChi['the_loai'] === (int)$dm['MaDanhMuc'] ? ' selected' : '' ?>>
                            <?= e($dm['TenDanhMuc']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="tac_gia" aria-label="Tác giả">
                    <option value="">Tác giả</option>
                    <?php foreach ($tuyChon['tacGia'] as $tg): ?>
                        <option value="<?= e($tg) ?>"<?= $tieuChi['tac_gia'] === $tg ? ' selected' : '' ?>><?= e($tg) ?></option>
                    <?php endforeach; ?>
                </select>

                <select name="nxb" aria-label="Nhà xuất bản">
                    <option value="">Nhà xuất bản</option>
                    <?php foreach ($tuyChon['nxb'] as $nxb): ?>
                        <option value="<?= e($nxb) ?>"<?= $tieuChi['nxb'] === $nxb ? ' selected' : '' ?>><?= e($nxb) ?></option>
                    <?php endforeach; ?>
                </select>

                <input type="number" name="gia_tu" min="0" step="1000" value="<?= e($tieuChi['gia_tu']) ?>"
                       placeholder="Giá từ (đ)" aria-label="Giá từ">
                <input type="number" name="gia_den" min="0" step="1000" value="<?= e($tieuChi['gia_den']) ?>"
                       placeholder="Giá đến (đ)" aria-label="Giá đến">

                <select name="sap_xep" aria-label="Sắp xếp">
                    <?php foreach (CtrlTimKiemLocSach::SAP_XEP as $khoa => [$ten]): ?>
                        <option value="<?= e($khoa) ?>"<?= $sapXepHienTai === $khoa ? ' selected' : '' ?>><?= e($ten) ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="tc-btn">Lọc</button>
                <?php if ($dangLoc || $sapXepHienTai !== 'moi'): ?>
                    <a class="tc-reset" href="<?= BASE_URL ?>trangchu.php">Xóa lọc</a>
                <?php endif; ?>
            </form>

            <!-- ===== Danh sách sách (UIXemDanhSachSach) ===== -->
            <section class="tc-content">
                <div class="tc-heading">
                    <h2><?= $dangLoc ? 'Kết quả' : 'Sách mới' ?></h2>
                    <span class="tc-total"><?= (int)$ketQua['tong'] ?> cuốn</span>
                </div>

                <?php if ($dsSach): ?>
                <div class="tc-grid">
                    <?php foreach ($dsSach as $sach):
                        $conHang = (int)$sach['SoLuongTon'] > 0;
                        $link    = urlChiTietSach((int)$sach['MaSach']);
                        $sao     = $saoSach[(int)$sach['MaSach']] ?? null;
                        $tag     = $link ? 'a' : 'div';
                    ?>
                        <<?= $tag ?> class="tc-card"<?= $link ? ' href="' . e($link) . '"' : '' ?>>
                            <div class="tc-cover">
                                <span class="tc-cover-icon" aria-hidden="true">📖</span>
                                <?php if (!empty($sach['AnhBia'])): ?>
                                    <img src="<?= e(BASE_URL . $sach['AnhBia']) ?>" alt="<?= e($sach['TenSach']) ?>"
                                         loading="lazy" onerror="this.remove()">
                                <?php endif; ?>
                            </div>
                            <h3><?= e($sach['TenSach']) ?></h3>
                            <p class="tc-author"><?= e($sach['TacGia'] ?: 'Chưa rõ tác giả') ?></p>
                            <?php if ($sao): ?>
                                <p class="tc-rate">★ <?= e($sao['sao']) ?> <small>(<?= (int)$sao['luot'] ?>)</small></p>
                            <?php endif; ?>
                            <div class="tc-bottom">
                                <strong class="tc-price"><?= dinhDangTien($sach['GiaBan']) ?></strong>
                                <span class="tc-stock <?= $conHang ? 'con' : 'het' ?>"><?= $conHang ? 'Còn hàng' : 'Hết hàng' ?></span>
                            </div>
                        </<?= $tag ?>>
                    <?php endforeach; ?>
                </div>

                <?php if ($ketQua['tongTrang'] > 1): ?>
                <nav class="tc-paging" aria-label="Phân trang">
                    <?php if ($ketQua['trang'] > 1): ?>
                        <a href="<?= e(urlTrang($ketQua['trang'] - 1)) ?>">‹ Trước</a>
                    <?php endif; ?>
                    <span>Trang <?= (int)$ketQua['trang'] ?> / <?= (int)$ketQua['tongTrang'] ?></span>
                    <?php if ($ketQua['trang'] < $ketQua['tongTrang']): ?>
                        <a href="<?= e(urlTrang($ketQua['trang'] + 1)) ?>">Sau ›</a>
                    <?php endif; ?>
                </nav>
                <?php endif; ?>

                <?php else: ?>
                    <p class="tc-empty">Không tìm thấy sách phù hợp.</p>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>

<?php include __DIR__ . "/layout/footer.php"; ?>