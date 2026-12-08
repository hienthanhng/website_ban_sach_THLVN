<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Thêm sách mới';
$moTa = 'Nhập thông tin sách mới. Sách được lưu ở trạng thái chờ duyệt và gửi thông báo cho quản trị viên.';

$loi = []; $ok = false;
$v = ['ten' => '', 'tacGia' => '', 'gia' => '', 'moTa' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : ''); }
    if ($v['ten'] === '')    { $loi[] = 'Vui lòng nhập tên sách.'; }
    if ($v['tacGia'] === '') { $loi[] = 'Vui lòng nhập tác giả.'; }
    if (!ctype_digit($v['gia']) || (int)$v['gia'] <= 0) { $loi[] = 'Giá bán phải là số nguyên lớn hơn 0 (đơn vị: đồng).'; }
    if ($v['moTa'] === '')   { $loi[] = 'Vui lòng nhập mô tả sách.'; }
    if (isset($_FILES['anhBia']) && $_FILES['anhBia']['error'] === UPLOAD_ERR_OK) {
        $duoi = strtolower(pathinfo($_FILES['anhBia']['name'], PATHINFO_EXTENSION));
        if (!in_array($duoi, ['jpg', 'jpeg', 'png', 'webp'], true)) { $loi[] = 'Ảnh bìa chỉ nhận định dạng JPG, PNG hoặc WEBP.'; }
    }
    if (count($loi) === 0) { $ok = true; }
}
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($ok): ?>
            <div class="alert success">Thêm sách mới thành công! Sách đã được lưu ở trạng thái <b>chờ duyệt</b> và hệ thống đã gửi thông báo đến quản trị viên.</div>
            <section class="card">
                <dl class="detail">
                    <dt>Tên sách</dt><dd><?= e($v['ten']) ?></dd>
                    <dt>Tác giả</dt><dd><?= e($v['tacGia']) ?></dd>
                    <dt>Giá bán</dt><dd class="money"><?= tien($v['gia']) ?></dd>
                    <dt>Mô tả</dt><dd><?= e($v['moTa']) ?></dd>
                    <dt>Trạng thái</dt><dd><span class="badge warn">Chờ duyệt</span></dd>
                </dl>
                <div class="row-actions"><a class="btn fill" href="sach-them.php">Thêm sách khác</a><a class="btn" href="trang-chu.php">Về trang chủ</a></div>
            </section>
        <?php else: ?>
            <?php if ($loi): ?>
                <div class="alert error">Không thể thêm sách, vui lòng kiểm tra lại:
                    <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <form class="card" method="post" action="sach-them.php" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="field"><label>Tên sách <span class="req">*</span></label><input type="text" name="ten" value="<?= e($v['ten']) ?>"></div>
                    <div class="field"><label>Tác giả <span class="req">*</span></label><input type="text" name="tacGia" value="<?= e($v['tacGia']) ?>"></div>
                    <div class="field"><label>Giá bán (đồng) <span class="req">*</span></label><input type="number" name="gia" min="1" value="<?= e($v['gia']) ?>"></div>
                    <div class="field"><label>Ảnh bìa</label><input type="file" name="anhBia" accept=".jpg,.jpeg,.png,.webp"></div>
                </div>
                <div class="field">
                    <label>Mô tả <span class="req">*</span></label>
                    <textarea name="moTa" placeholder="Giới thiệu ngắn về nội dung sách..."><?= e($v['moTa']) ?></textarea>
                </div>
                <div class="row-actions">
                    <button class="btn fill" type="submit">Gửi</button>
                    <a class="btn gray" href="trang-chu.php">Hủy</a>
                </div>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>