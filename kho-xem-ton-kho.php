<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Xem tồn kho';
$moTa = 'Theo dõi số lượng sách trong kho và cảnh báo sách sắp hết / hết hàng.';

$loc = isset($_GET['loc']) ? $_GET['loc'] : 'tat-ca';
$soHet = 0; $soSap = 0;
foreach ($sachs as $s) {
    if ($s['ton'] == 0) { $soHet++; } elseif ($s['ton'] <= $NGUONG) { $soSap++; }
}
$danhSach = array_filter($sachs, function ($s) use ($loc, $NGUONG) {
    if ($loc === 'het') { return $s['ton'] == 0; }
    if ($loc === 'sap') { return $s['ton'] > 0 && $s['ton'] <= $NGUONG; }
    return true;
});
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($soHet + $soSap > 0): ?>
            <div class="alert warning">
                Cảnh báo: có <b><?= $soHet ?></b> sách hết hàng và <b><?= $soSap ?></b> sách sắp hết (còn ≤ <?= $NGUONG ?> cuốn).
                Hãy <a href="kho-lap-phieu-nhap.php"><b>lập phiếu nhập</b></a> kịp thời.
            </div>
        <?php endif; ?>

        <section class="card">
            <div class="head">
                <h2>Danh sách tồn kho</h2>
                <div class="pills" style="margin:0">
                    <a class="pill <?= $loc === 'tat-ca' ? 'fill' : '' ?>" href="?loc=tat-ca">Tất cả</a>
                    <a class="pill <?= $loc === 'het' ? 'fill' : '' ?>" href="?loc=het">Hết hàng (<?= $soHet ?>)</a>
                    <a class="pill <?= $loc === 'sap' ? 'fill' : '' ?>" href="?loc=sap">Sắp hết (<?= $soSap ?>)</a>
                </div>
            </div>
            <div style="overflow-x:auto">
                <table>
                    <thead><tr><th>Mã sách</th><th>Tên sách</th><th>Tác giả</th><th>Tồn kho</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    <?php foreach ($danhSach as $s): $tt = trangThaiKho($s['ton'], $NGUONG); ?>
                        <tr>
                            <td><?= e($s['ma']) ?></td>
                            <td><b><?= e($s['ten']) ?></b></td>
                            <td><?= e($s['tacGia']) ?></td>
                            <td><b><?= (int)$s['ton'] ?></b></td>
                            <td><span class="badge <?= $tt[0] ?>"><?= $tt[1] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($danhSach) === 0): ?>
                        <tr><td colspan="5" class="muted">Không có sách nào ở trạng thái này.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
<?php require __DIR__ . '/inc/cuoi.php'; ?>