<?php
// Trang khuyến mãi: khách ghé thăm và khách hàng đều xem được -> KHÔNG gọi checkSession().
include(__DIR__ . "/../layout/header.php");

// Chuỗi mô tả mức giảm: "Giảm 10%" / "Giảm 20.000 đ"
function kmMoTaGiam(array $k): string
{
    return $k['LoaiGiam'] === 'phan tram'
        ? 'Giảm ' . rtrim(rtrim(number_format((float)$k['GiaTriGiam'], 2, ',', '.'), '0'), ',') . '%'
        : 'Giảm ' . dinhDangTien($k['GiaTriGiam']);
}

// Vẽ 1 thẻ mã giảm giá ($sapDienRa = true: chưa đến ngày bắt đầu, không cho sao chép)
function kmVeThe(array $k, bool $sapDienRa = false): void
{
    ?>
    <div class="km-card<?= $sapDienRa ? ' soon' : '' ?>">
        <div class="km-left">
            <strong><?= e(kmMoTaGiam($k)) ?></strong>
            <small><?= (float)$k['DonToiThieu'] > 0 ? 'Đơn từ ' . dinhDangTien($k['DonToiThieu']) : 'Không yêu cầu đơn tối thiểu' ?></small>
        </div>
        <div class="km-right">
            <span class="km-code"><?= e($k['MaCode']) ?></span>
            <ul>
                <li>Áp dụng: <?= $k['TenDanhMuc'] ? 'thể loại ' . e($k['TenDanhMuc']) : 'tất cả sách' ?></li>
                <?php if ($sapDienRa): ?>
                    <li>Bắt đầu: <?= e(date('d/m/Y', strtotime($k['NgayBatDau']))) ?></li>
                <?php else: ?>
                    <li>Còn lại: <?= (int)($k['ConLai'] ?? $k['SoLuong']) ?> lượt</li>
                <?php endif; ?>
                <li>Hết hạn: <?= e(date('d/m/Y', strtotime($k['NgayKetThuc']))) ?></li>
            </ul>
            <?php if ($sapDienRa): ?>
                <span class="km-soon-tag">Sắp diễn ra</span>
            <?php else: ?>
                <button type="button" class="km-copy" data-code="<?= e($k['MaCode']) ?>">Sao chép mã</button>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

$cot = "k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.DonToiThieu, k.SoLuong, k.NgayBatDau, k.NgayKetThuc, d.TenDanhMuc,
        (k.SoLuong - (SELECT COUNT(*) FROM DonHang h WHERE h.MaKhuyenMai = k.MaKhuyenMai AND h.TrangThai <> 'da huy')) AS ConLai";

// 1. Mã đang diễn ra: còn hiệu lực, còn lượt thực tế, trong thời hạn
$dangDienRa = $conn->query(
    "SELECT $cot
     FROM KhuyenMai k
     LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
     WHERE k.TrangThai = 'con hieu luc'
       AND k.SoLuong > (SELECT COUNT(*) FROM DonHang h2 WHERE h2.MaKhuyenMai = k.MaKhuyenMai AND h2.TrangThai <> 'da huy')
       AND NOW() BETWEEN k.NgayBatDau AND k.NgayKetThuc
     ORDER BY k.NgayKetThuc ASC"
);

// 2. Mã sắp diễn ra: chưa đến ngày bắt đầu
$sapDienRa = $conn->query(
    "SELECT $cot
     FROM KhuyenMai k
     LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
     WHERE k.TrangThai = 'con hieu luc'
       AND k.SoLuong > (SELECT COUNT(*) FROM DonHang h2 WHERE h2.MaKhuyenMai = k.MaKhuyenMai AND h2.TrangThai <> 'da huy')
       AND k.NgayBatDau > NOW()
     ORDER BY k.NgayBatDau ASC"
);

$breadcrumb = [
    ['Trang chủ', 'trangchu.php'],
    ['Khuyến mãi', null],
];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/danh-muc.css">
<link rel="stylesheet" href="<?= BASE_URL ?>css/khuyen-mai.css">

<div class="layout">
    <?php include(__DIR__ . "/../layout/sidebar.php"); ?>

    <main class="main">
        <?php include(__DIR__ . "/../layout/breadcrumb.php"); ?>
        <div class="dm-page">

            <div class="dm-banner">
                <div>
                    <span>NHÀ SÁCH TRỰC TUYẾN</span>
                    <h1>Khuyến mãi</h1>
                    <p>Sao chép mã giảm giá và nhập khi đặt hàng để được giảm tiền.</p>
                </div>
                <div class="dm-banner-icon">🎁</div>
            </div>

            <section class="dm-content">
                <div class="dm-heading">
                    <div>
                        <h2>Mã giảm giá đang diễn ra</h2>
                        <p>Mỗi mã có thời hạn, số lượt và điều kiện áp dụng riêng.</p>
                    </div>
                    <?php if ($dangDienRa): ?>
                        <span class="dm-total"><?= $dangDienRa->num_rows ?> mã</span>
                    <?php endif; ?>
                </div>

                <?php if ($dangDienRa && $dangDienRa->num_rows > 0): ?>
                    <div class="km-grid">
                        <?php while ($k = $dangDienRa->fetch_assoc()) kmVeThe($k); ?>
                    </div>
                <?php else: ?>
                    <p class="km-empty">Hiện chưa có mã giảm giá nào đang diễn ra.</p>
                <?php endif; ?>
            </section>

            <?php if ($sapDienRa && $sapDienRa->num_rows > 0): ?>
            <section class="dm-content km-section-gap">
                <div class="dm-heading">
                    <div>
                        <h2>Sắp diễn ra</h2>
                        <p>Những mã sẽ có hiệu lực trong thời gian tới.</p>
                    </div>
                    <span class="dm-total"><?= $sapDienRa->num_rows ?> mã</span>
                </div>
                <div class="km-grid">
                    <?php while ($k = $sapDienRa->fetch_assoc()) kmVeThe($k, true); ?>
                </div>
            </section>
            <?php endif; ?>

        </div>
    </main>
</div>

<script>
// Nút "Sao chép mã"
document.querySelectorAll('.km-copy').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var ma = btn.dataset.code;
        function xong() {
            btn.textContent = 'Đã sao chép ✓';
            btn.classList.add('done');
            setTimeout(function () { btn.textContent = 'Sao chép mã'; btn.classList.remove('done'); }, 1800);
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(ma).then(xong);
        } else {
            var t = document.createElement('textarea');
            t.value = ma; document.body.appendChild(t); t.select();
            try { document.execCommand('copy'); } catch (err) {}
            document.body.removeChild(t); xong();
        }
    });
});
</script>

<?php include(__DIR__ . "/../layout/footer.php"); ?>
