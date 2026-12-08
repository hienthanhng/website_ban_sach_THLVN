<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Sửa thông tin sách';
$moTa = 'Chọn sách cần sửa, chỉnh thông tin rồi lưu.';

$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$s = timTheoMa($sachs, $ma);
$loi = []; $ok = false;
$v = $s ? ['ten' => $s['ten'], 'tacGia' => $s['tacGia'], 'gia' => (string)$s['gia'], 'moTa' => ''] : [];
if ($s && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim(isset($_POST[$k]) ? $_POST[$k] : ''); }
    if ($v['ten'] === '')    { $loi[] = 'Tên sách không được để trống.'; }
    if ($v['tacGia'] === '') { $loi[] = 'Tác giả không được để trống.'; }
    if (!ctype_digit($v['gia']) || (int)$v['gia'] <= 0) { $loi[] = 'Giá bán phải là số nguyên lớn hơn 0.'; }
    if (count($loi) === 0) { $ok = true; }
}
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
                        <td><?= e($b['ma']) ?></td><td><b><?= e($b['ten']) ?></b></td><td><?= e($b['tacGia']) ?></td>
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
                <form class="card" method="post" action="sach-sua.php?ma=<?= e($ma) ?>">
                    <h2 style="margin-bottom:14px">Sửa sách <?= e($s['ma']) ?></h2>
                    <div class="form-grid">
                        <div class="field"><label>Tên sách <span class="req">*</span></label><input type="text" name="ten" value="<?= e($v['ten']) ?>"></div>
                        <div class="field"><label>Tác giả <span class="req">*</span></label><input type="text" name="tacGia" value="<?= e($v['tacGia']) ?>"></div>
                        <div class="field"><label>Giá bán (đồng) <span class="req">*</span></label><input type="number" name="gia" min="1" value="<?= e($v['gia']) ?>"></div>
                    </div>
                    <div class="field"><label>Mô tả</label><textarea name="moTa"><?= e($v['moTa']) ?></textarea></div>
                    <div class="row-actions">
                        <button class="btn fill" type="submit">Lưu</button>
                        <a class="btn gray" href="sach-sua.php">Hủy</a>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>