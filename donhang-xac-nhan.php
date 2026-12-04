<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Xác nhận đơn hàng';
$moTa = 'Xem chi tiết đơn chờ xử lý, hệ thống kiểm tra điều kiện rồi nhân viên xác nhận hoặc từ chối.';

$donCho = array_values(array_filter($donHangs, function ($d) { return $d['trangThai'] === 'cho'; }));
$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$don = null;
foreach ($donCho as $d) { if ($d['ma'] === $ma) { $don = $d; } }

$lyDo = []; $ketQua = '';
if ($don) {
    foreach ($don['items'] as $it) {
        $s = timTheoMa($sachs, $it['ma']);
        if (!$s || $s['ton'] < $it['sl']) {
            $ten = $s ? $s['ten'] : $it['ma'];
            $con = $s ? $s['ton'] : 0;
            $lyDo[] = 'Sách "' . $ten . '" không đủ tồn kho (cần ' . $it['sl'] . ', còn ' . $con . ').';
        }
    }
    if (trim($don['sdt']) === '' || trim($don['diaChi']) === '') { $lyDo[] = 'Thiếu thông tin liên hệ của khách hàng.'; }
    $duDieuKien = (count($lyDo) === 0);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $hanhDong = isset($_POST['hanhDong']) ? $_POST['hanhDong'] : '';
        if ($hanhDong === 'xacnhan' && $duDieuKien) { $ketQua = 'xacnhan'; }
        if ($hanhDong === 'tuchoi') { $ketQua = 'tuchoi'; }
    }
}
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <div class="head"><h2>Đơn hàng chờ xử lý (<?= count($donCho) ?>)</h2></div>
            <div style="overflow-x:auto">
                <table>
                    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($donCho as $d): ?>
                        <tr class="<?= $d['ma'] === $ma ? 'chon' : '' ?>">
                            <td>#<?= e($d['ma']) ?></td><td><?= e($d['khach']) ?></td><td><?= e($d['ngay']) ?></td>
                            <td class="money"><?= tien(tongDon($d, $sachs)) ?></td>
                            <td><span class="badge warn">Chờ xử lý</span></td>
                            <td><a href="?ma=<?= e($d['ma']) ?>">Xem chi tiết</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($don): ?>
            <section class="card">
                <h2 style="margin-bottom:14px">Chi tiết đơn #<?= e($don['ma']) ?></h2>
                <dl class="detail">
                    <dt>Khách hàng</dt><dd><?= e($don['khach']) ?></dd>
                    <dt>Số điện thoại</dt><dd><?= e($don['sdt']) ?></dd>
                    <dt>Địa chỉ giao</dt><dd><?= e($don['diaChi']) ?></dd>
                    <dt>Ngày đặt</dt><dd><?= e($don['ngay']) ?></dd>
                </dl>
                <table>
                    <thead><tr><th>Sách</th><th>Đơn giá</th><th>Số lượng</th><th>Tồn kho</th><th>Thành tiền</th></tr></thead>
                    <tbody>
                    <?php foreach ($don['items'] as $it): $s = timTheoMa($sachs, $it['ma']); ?>
                        <tr>
                            <td><b><?= e($s['ten']) ?></b></td><td><?= tien($s['gia']) ?></td><td><?= (int)$it['sl'] ?></td>
                            <td class="<?= $s['ton'] >= $it['sl'] ? 'tag-ok' : 'tag-bad' ?>"><?= (int)$s['ton'] ?></td>
                            <td class="money"><?= tien($s['gia'] * $it['sl']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr><td colspan="4" class="right"><b>Tổng cộng</b></td><td class="money"><?= tien(tongDon($don, $sachs)) ?></td></tr>
                    </tbody>
                </table>

                <div style="margin-top:16px">
                <?php if ($ketQua === 'xacnhan'): ?>
                    <div class="alert success">Xác nhận đơn hàng thành công! Trạng thái đơn đã chuyển sang "Đã xác nhận".</div>
                    <div class="row-actions"><a class="btn fill" href="donhang-xac-nhan.php">Quay lại danh sách</a><a class="btn" href="donhang-cap-nhat-trang-thai.php">Cập nhật trạng thái đơn</a></div>
                <?php elseif ($ketQua === 'tuchoi'): ?>
                    <div class="alert info">Đã từ chối đơn hàng #<?= e($don['ma']) ?>.</div>
                    <div class="row-actions"><a class="btn fill" href="donhang-xac-nhan.php">Quay lại danh sách</a></div>
                <?php elseif ($duDieuKien): ?>
                    <div class="alert success">Đơn hàng đủ điều kiện xác nhận.</div>
                    <form method="post" class="row-actions">
                        <button class="btn fill" type="submit" name="hanhDong" value="xacnhan">Xác nhận đơn hàng</button>
                        <button class="btn red" type="submit" name="hanhDong" value="tuchoi">Từ chối đơn hàng</button>
                    </form>
                <?php else: ?>
                    <div class="alert error">Đơn hàng không đủ điều kiện xác nhận:
                        <ul><?php foreach ($lyDo as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                    </div>
                    <form method="post" class="row-actions">
                        <button class="btn red" type="submit" name="hanhDong" value="tuchoi">Từ chối đơn hàng</button>
                        <a class="btn gray" href="donhang-xac-nhan.php">Quay lại</a>
                    </form>
                <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>