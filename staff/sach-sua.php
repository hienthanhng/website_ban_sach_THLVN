<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Sửa thông tin sách';

$ma  = isset($_GET['ma']) ? $_GET['ma'] : '';
$s   = timTheoMa($sachs, $ma);
$kq  = layKetQua('sua_sach');   // kết quả do xu-ly-sua-sach.php lưu lại
$ok  = $kq && $kq['ok'];
$loi = ($kq && !$kq['ok']) ? $kq['loi'] : [];
$v   = $kq ? $kq['v'] : ($s ? [
    'ten'     => $s['ten'],
    'tacGia'  => $s['tacGia'],
    'gia'     => (string)$s['gia'],
    'moTa'    => $s['moTa'],
    'danhMuc' => $s['maDanhMuc'],
    'nxb'     => $s['nxb'],
    'namXB'   => $s['namXB'],
    'isbn'    => $s['isbn'],
] : []);
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <div class="head"><h2>Chọn sách cần sửa</h2></div>
            <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Mã</th><th>Tên sách</th><th>Tác giả</th><th>Giá bán</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($sachs as $b): ?>
                    <tr class="<?= $b['ma'] === $ma ? 'chon' : '' ?>">
                        <td>#<?= e($b['ma']) ?></td><td><b><?= e($b['ten']) ?></b></td><td><?= e($b['tacGia']) ?></td>
                        <td class="money"><?= tien($b['gia']) ?></td><td><a href="?ma=<?= e($b['ma']) ?>">Sửa</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>

        <?php if ($s): ?>
            <?php if ($ok): ?>
                <div class="alert success">Cập nhật thành công! Thông tin sách "<?= e($v['ten']) ?>" đã được lưu.</div>
            <?php else: ?>
                <?php if ($loi): ?>
                    <div class="alert error">Không thể lưu, vui lòng sửa lại:
                        <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <form class="card" method="post" action="xu-ly-sua-sach.php" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="ma" value="<?= e($ma) ?>">
                    <h2 style="margin-bottom:14px">Sửa sách #<?= e($s['ma']) ?></h2>
                    <div class="form-grid">
                        <div class="field"><label>Tên sách <span class="req">*</span></label><input type="text" name="ten" value="<?= e($v['ten']) ?>" required></div>
                        <div class="field"><label>Tác giả <span class="req">*</span></label><input type="text" name="tacGia" value="<?= e($v['tacGia']) ?>" required></div>
                        <div class="field"><label>Giá bán (đồng) <span class="req">*</span></label><input type="number" name="gia" min="1" value="<?= e($v['gia']) ?>" required></div>
                        <div class="field"><label>Danh mục <span class="req">*</span></label>
                            <select name="danhMuc" required>
                                <?php foreach ($danhMucs as $dm): ?>
                                    <option value="<?= (int)$dm['MaDanhMuc'] ?>" <?= (string)$v['danhMuc'] === (string)$dm['MaDanhMuc'] ? 'selected' : '' ?>><?= e($dm['TenDanhMuc']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field"><label>Nhà xuất bản</label><input type="text" name="nxb" value="<?= e($v['nxb']) ?>"></div>
                        <div class="field"><label>Năm xuất bản</label><input type="number" name="namXB" min="1900" max="<?= date('Y') + 1 ?>" value="<?= e($v['namXB']) ?>"></div>
                        <div class="field"><label>ISBN</label><input type="text" name="isbn" maxlength="20" value="<?= e($v['isbn']) ?>"></div>
                        <div class="field"><label>Ảnh bìa mới (tùy chọn)</label><input type="file" name="anhBia" accept=".jpg,.jpeg,.png,.webp"></div>
                    </div>
                    <div class="field"><label>Mô tả</label><textarea name="moTa"><?= e($v['moTa']) ?></textarea></div>
                    <div class="row-actions">
                        <button class="btn fill" type="submit">Lưu thay đổi</button>
                        <a class="btn gray" href="sach-sua.php">Hủy</a>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>
