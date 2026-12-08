<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Tra cứu khách hàng';
$moTa = 'Tìm khách hàng theo tên hoặc số điện thoại để xem hồ sơ và lịch sử mua hàng (mật khẩu được ẩn).';

$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$ketQua = [];
if ($q !== '') {
    foreach ($khachHangs as $k) {
        if (mb_stripos($k['ten'], $q) !== false || strpos($k['sdt'], $q) !== false) { $ketQua[] = $k; }
    }
}
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <form method="get" class="form-grid" style="grid-template-columns:1fr auto;align-items:end;margin-bottom:0">
                <div class="field"><label>Tên hoặc số điện thoại khách hàng</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Ví dụ: Trần Thị B hoặc 0901234567"></div>
                <button class="btn fill" type="submit">Tìm kiếm</button>
            </form>
        </section>

        <?php if ($q !== '' && count($ketQua) === 0): ?>
            <div class="alert info">Không tìm thấy thông tin khách hàng phù hợp với "<?= e($q) ?>".</div>
        <?php endif; ?>

        <?php foreach ($ketQua as $k): ?>
            <section class="card">
                <div class="head">
                    <h2><?= e($k['ten']) ?> (<?= e($k['ma']) ?>)</h2>
                    <?php if ($k['khoa']): ?><span class="badge danger">Tài khoản đã khóa</span><?php else: ?><span class="badge ok">Đang hoạt động</span><?php endif; ?>
                </div>
                <dl class="detail">
                    <dt>Số điện thoại</dt><dd><?= e($k['sdt']) ?></dd>
                    <dt>Email</dt><dd><?= e($k['email']) ?></dd>
                    <dt>Mật khẩu</dt><dd>••••••••  <span class="muted">(được ẩn)</span></dd>
                    <?php if ($k['khoa']): ?><dt>Lý do khóa</dt><dd><?= e($k['lyDoKhoa']) ?></dd><?php endif; ?>
                </dl>
                <div class="label" style="margin-bottom:8px">Lịch sử mua hàng</div>
                <?php $lichSu = array_filter($donHangs, function ($d) use ($k) { return $d['khach'] === $k['ten']; }); ?>
                <?php if (count($lichSu) === 0): ?>
                    <p class="muted">Khách hàng chưa có đơn hàng nào.</p>
                <?php else: ?>
                    <table>
                        <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead>
                        <tbody>
                        <?php foreach ($lichSu as $d): ?>
                            <tr><td>#<?= e($d['ma']) ?></td><td><?= e($d['ngay']) ?></td><td class="money"><?= tien(tongDon($d, $sachs)) ?></td>
                                <td><?= $d['trangThai'] === 'cho' ? '<span class="badge warn">Chờ xử lý</span>' : '<span class="badge ok">Đã xác nhận</span>' ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>