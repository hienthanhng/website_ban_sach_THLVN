<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Cập nhật trạng thái đơn hàng';
$moTa = 'Chuyển đơn đã xác nhận sang "Đã giao cho đơn vị vận chuyển".';

$daXacNhan = array_values(array_filter($donHangs, function ($d) { return $d['trangThai'] === 'daxacnhan'; }));
$ketQua = ''; $loi = ''; $maChon = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = isset($_POST['hanhDong']) ? $_POST['hanhDong'] : '';
    $maChon = isset($_POST['don']) ? $_POST['don'] : '';
    $trangThai = isset($_POST['trangThai']) ? $_POST['trangThai'] : '';
    if ($hanhDong === 'huy') {
        $ketQua = 'huy';
    } elseif ($hanhDong === 'luu') {
        if ($maChon === '' || $trangThai !== 'dagiao') { $loi = 'Vui lòng chọn một đơn hàng và trạng thái "Đã giao cho đơn vị vận chuyển".'; }
        else { $ketQua = 'luu'; }
    }
}
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($ketQua === 'luu'): ?>
            <div class="alert success">Cập nhật thành công! Đơn #<?= e($maChon) ?> đã chuyển sang "Đã giao cho đơn vị vận chuyển".</div>
            <div class="row-actions"><a class="btn fill" href="donhang-cap-nhat-trang-thai.php">Cập nhật đơn khác</a></div>
        <?php elseif ($ketQua === 'huy'): ?>
            <div class="alert info">Đã hủy thao tác cập nhật. Trạng thái đơn hàng được giữ nguyên.</div>
            <div class="row-actions"><a class="btn fill" href="donhang-cap-nhat-trang-thai.php">Quay lại</a></div>
        <?php else: ?>
            <?php if ($loi): ?><div class="alert error"><?= e($loi) ?></div><?php endif; ?>
            <form class="card" method="post" action="donhang-cap-nhat-trang-thai.php">
                <div class="label" style="margin-bottom:8px">1. Chọn đơn hàng cần giao</div>
                <table>
                    <thead><tr><th></th><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái hiện tại</th></tr></thead>
                    <tbody>
                    <?php foreach ($daXacNhan as $d): ?>
                        <tr>
                            <td><input type="radio" name="don" value="<?= e($d['ma']) ?>" <?= $maChon === $d['ma'] ? 'checked' : '' ?> style="width:auto"></td>
                            <td>#<?= e($d['ma']) ?></td><td><?= e($d['khach']) ?></td><td><?= e($d['ngay']) ?></td>
                            <td class="money"><?= tien(tongDon($d, $sachs)) ?></td><td><span class="badge ok">Đã xác nhận</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="field" style="margin-top:16px;max-width:420px">
                    <label>2. Trạng thái mới <span class="req">*</span></label>
                    <select name="trangThai">
                        <option value="">— Chọn trạng thái —</option>
                        <option value="dagiao">Đã giao cho đơn vị vận chuyển</option>
                    </select>
                </div>
                <div class="row-actions">
                    <button class="btn fill" type="submit" name="hanhDong" value="luu">Lưu</button>
                    <button class="btn gray" type="submit" name="hanhDong" value="huy">Hủy thao tác</button>
                </div>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>