<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Thêm sách mới';
$moTa = 'Nhập thông tin sách mới. Sách được lưu ở trạng thái chờ duyệt và gửi thông báo cho quản trị viên.';

// Kết quả do xu-ly-them-sach.php lưu lại (chỉ hiện một lần)
$kq  = layKetQua('them_sach');
$ok  = $kq && $kq['ok'];
$loi = ($kq && !$kq['ok']) ? $kq['loi'] : [];
$v   = $kq ? $kq['v'] : ['ten' => '', 'tacGia' => '', 'gia' => '', 'moTa' => '', 'danhMuc' => ''];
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
            <form class="card" method="post" action="xu-ly-them-sach.php" enctype="multipart/form-data"><?= csrfField() ?>
                <div class="form-grid">
                    <div class="field"><label>Tên sách <span class="req">*</span></label><input type="text" name="ten" value="<?= e($v['ten']) ?>"></div>
                    <div class="field"><label>Tác giả <span class="req">*</span></label><input type="text" name="tacGia" value="<?= e($v['tacGia']) ?>"></div>
                    <div class="field"><label>Giá bán (đồng) <span class="req">*</span></label><input type="number" name="gia" min="1" value="<?= e($v['gia']) ?>"></div>
                    <div class="field"><label>Danh mục <span class="req">*</span></label>
                        <select name="danhMuc">
                            <option value="">— Chọn danh mục —</option>
                            <?php foreach ($danhMucs as $dm): ?><option value="<?= (int)$dm['MaDanhMuc'] ?>" <?= $v['danhMuc'] === (string)$dm['MaDanhMuc'] ? 'selected' : '' ?>><?= e($dm['TenDanhMuc']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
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