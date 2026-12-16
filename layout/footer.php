<?php
/** Footer chung. Mặc định chỉ có dòng bản quyền.
 *  Muốn hiện khối LIÊN HỆ (chỉ trang chủ dùng): ở trang đó, TRƯỚC khi include file này, khai báo
 *      $footerLienHe = true;
 */
$hienLienHe = !empty($footerLienHe);
if ($hienLienHe) {
    $ch = thongTinCuaHang();
}
?>
<?php if ($hienLienHe): ?>
<footer class="site-footer" id="lien-he">
    <div class="sf-inner">
        <div class="sf-col sf-brand">
            <h3><?= e($ch['ten']) ?></h3>
            <p>Chúng tôi luôn sẵn sàng hỗ trợ và tư vấn sách cho bạn.</p>
            <a class="sf-btn" href="<?= BASE_URL ?>customer/lien-he.php">Gửi yêu cầu hỗ trợ</a>
        </div>
        <div class="sf-col">
            <h4>Liên hệ</h4>
            <ul class="sf-list">
                <li><span aria-hidden="true">📍</span><?= e($ch['diaChi']) ?></li>
                <li><span aria-hidden="true">📞</span><a href="tel:<?= e(preg_replace('/\s+/', '', $ch['sdt'])) ?>"><?= e($ch['sdt']) ?></a></li>
                <li><span aria-hidden="true">✉️</span><a href="mailto:<?= e($ch['email']) ?>"><?= e($ch['email']) ?></a></li>
                <li><span aria-hidden="true">🕒</span><?= e($ch['gioLam']) ?></li>
            </ul>
        </div>
    </div>
    <div class="sf-copy">&copy; Nhà sách trực tuyến - Nhóm 4</div>
</footer>
<?php else: ?>
<footer class="custom-footer">
    &copy; Nhà sách trực tuyến - Nhóm 4
</footer>
<?php endif; ?>
<?php
$vaiTroChat = $_SESSION['role'] ?? '';
if ($vaiTroChat !== ROLE_ADMIN && $vaiTroChat !== ROLE_STAFF) {
    include __DIR__ . "/chat-ho-tro.php";
}
?>
</body>
</html>