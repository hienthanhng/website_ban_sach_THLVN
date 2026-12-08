<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Xem đơn hàng đã xác nhận';
$moTa = 'Tra cứu các đơn hàng đã được xác nhận và xem chi tiết từng đơn.';

$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$ketQua = array_values(array_filter($donHangs, function ($d) use ($q) {
    if ($d['trangThai'] !== 'daxacnhan') { return false; }
    if ($q === '') { return true; }
    return mb_stripos($d['ma'], $q) !== false || mb_stripos($d['khach'], $q) !== false;
}));
$don = null;
foreach ($ketQua as $d) { if ($d['ma'] === $ma) { $don = $d; } }
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <form method="get" class="form-grid" style="grid-template-columns:1fr auto;align-items:end;margin-bottom:0">
                <div class="field"><label>Tìm đơn hàng đã xác nhận</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Nhập mã đơn hoặc tên khách hàng"></div>
                <button class="btn fill" type="submit">Tìm kiếm</button>
            </form>
        </section>

        <section class="card">
            <?php if (count($ketQua) === 0): ?>
                <div class="alert info">Không tìm thấy dữ liệu đơn hàng phù hợp.</div>
            <?php else: ?>
                <div style="overflow-x:auto">
                <table>
                    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($ketQua as $d): ?>
                        <tr class="<?= $d['ma'] === $ma ? 'chon' : '' ?>">
                            <td>#<?= e($d['ma']) ?></td><td><?= e($d['khach']) ?></td><td><?= e($d['ngay']) ?></td>
                            <td class="money"><?= tien(tongDon($d, $sachs)) ?></td><td><span class="badge ok">Đã xác nhận</span></td>
                            <td><a href="?q=<?= urlencode($q) ?>&ma=<?= e($d['ma']) ?>">Xem chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($don): ?>
            <section class="card">
                <h2 style="margin-bottom:14px">Chi tiết đơn #<?= e($don['ma']) ?></h2>
                <dl class="detail">
                    <dt>Khách hàng</dt><dd><?= e($don['khach']) ?> – <?= e($don['sdt']) ?></dd>
                    <dt>Địa chỉ giao</dt><dd><?= e($don['diaChi']) ?></dd>
                    <dt>Ngày đặt</dt><dd><?= e($don['ngay']) ?></dd>
                </dl>
                <table>
                    <thead><tr><th>Sách</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th></tr></thead>
                    <tbody>
                    <?php foreach ($don['items'] as $it): $s = timTheoMa($sachs, $it['ma']); ?>
                        <tr><td><b><?= e($s['ten']) ?></b></td><td><?= tien($s['gia']) ?></td><td><?= (int)$it['sl'] ?></td><td class="money"><?= tien($s['gia'] * $it['sl']) ?></td></tr>
                    <?php endforeach; ?>
                    <tr><td colspan="3" class="right"><b>Tổng cộng</b></td><td class="money"><?= tien(tongDon($don, $sachs)) ?></td></tr>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>