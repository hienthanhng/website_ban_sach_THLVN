<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Tìm sách nội bộ';
$moTa = 'Tra cứu sách theo tên, tác giả hoặc mã sách và xem chi tiết.';

$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$ketQua = [];
if ($q !== '') {
    foreach ($sachs as $b) {
        if (mb_stripos($b['ten'], $q) !== false || mb_stripos($b['tacGia'], $q) !== false || mb_stripos($b['ma'], $q) !== false) { $ketQua[] = $b; }
    }
}
$chiTiet = timTheoMa($sachs, $ma);
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <form method="get" class="form-grid" style="grid-template-columns:1fr auto;align-items:end;margin-bottom:0">
                <div class="field"><label>Nhập từ khóa (tên, tác giả hoặc mã sách)</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Ví dụ: Nhà giả kim, Paulo Coelho, S002"></div>
                <button class="btn fill" type="submit">Tìm kiếm</button>
            </form>
        </section>

        <?php if ($q !== '' && count($ketQua) === 0): ?>
            <div class="alert info">Không tìm thấy sách phù hợp với "<?= e($q) ?>".</div>
        <?php endif; ?>

        <?php if (count($ketQua) > 0): ?>
            <section class="card">
                <div class="head"><h2>Kết quả (<?= count($ketQua) ?>)</h2></div>
                <table>
                    <thead><tr><th>Mã</th><th>Tên sách</th><th>Tác giả</th><th>Giá bán</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($ketQua as $b): ?>
                        <tr class="<?= $b['ma'] === $ma ? 'chon' : '' ?>">
                            <td><?= e($b['ma']) ?></td><td><b><?= e($b['ten']) ?></b></td><td><?= e($b['tacGia']) ?></td><td class="money"><?= tien($b['gia']) ?></td>
                            <td><a href="?q=<?= urlencode($q) ?>&ma=<?= e($b['ma']) ?>">Xem chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>

        <?php if ($chiTiet): $tt = trangThaiKho($chiTiet['ton'], $NGUONG); ?>
            <section class="card">
                <h2 style="margin-bottom:14px">Chi tiết sách</h2>
                <dl class="detail">
                    <dt>Mã sách</dt><dd><?= e($chiTiet['ma']) ?></dd>
                    <dt>Tên sách</dt><dd><?= e($chiTiet['ten']) ?></dd>
                    <dt>Tác giả</dt><dd><?= e($chiTiet['tacGia']) ?></dd>
                    <dt>Giá bán</dt><dd class="money"><?= tien($chiTiet['gia']) ?></dd>
                    <dt>Tồn kho</dt><dd><?= (int)$chiTiet['ton'] ?> <span class="badge <?= $tt[0] ?>"><?= $tt[1] ?></span></dd>
                </dl>
                <div class="row-actions">
                    <a class="btn fill" href="sach-sua.php?ma=<?= e($chiTiet['ma']) ?>">Sửa thông tin</a>
                    <a class="btn red" href="sach-an.php?ma=<?= e($chiTiet['ma']) ?>">Ẩn sách</a>
                </div>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>