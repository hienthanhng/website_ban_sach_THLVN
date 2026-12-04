<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Khóa tài khoản khách hàng';
$moTa = 'Khóa tài khoản nghi gian lận. Bắt buộc phải ghi lý do khóa.';

$loi = []; $ok = false; $khach = null; $lyDo = ''; $maChon = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $maChon = isset($_POST['kh']) ? $_POST['kh'] : '';
    $lyDo = trim(isset($_POST['lyDo']) ? $_POST['lyDo'] : '');
    $khach = timTheoMa($khachHangs, $maChon);
    if (!$khach) { $loi[] = 'Vui lòng chọn tài khoản khách hàng cần khóa.'; }
    elseif ($khach['khoa']) { $loi[] = 'Tài khoản này đã bị khóa trước đó.'; }
    if ($lyDo === '') { $loi[] = 'Bắt buộc phải nhập lý do khóa tài khoản.'; }
    if (count($loi) === 0) { $ok = true; }
}
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($ok): ?>
            <div class="alert success">Khóa tài khoản thành công!</div>
            <section class="card">
                <dl class="detail">
                    <dt>Khách hàng</dt><dd><?= e($khach['ten']) ?> (<?= e($khach['ma']) ?>)</dd>
                    <dt>Trạng thái mới</dt><dd><span class="badge danger">Đã khóa</span></dd>
                    <dt>Lý do khóa</dt><dd><?= e($lyDo) ?></dd>
                    <dt>Người thực hiện</dt><dd><?= e($nhanVien['ten']) ?> – <?= date('H:i d/m/Y') ?></dd>
                </dl>
                <div class="row-actions"><a class="btn fill" href="khachhang-khoa-tai-khoan.php">Khóa tài khoản khác</a></div>
            </section>
        <?php else: ?>
            <?php if ($loi): ?>
                <div class="alert error">Chưa thể khóa tài khoản:
                    <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <form class="card" method="post" action="khachhang-khoa-tai-khoan.php">
                <div class="field" style="max-width:520px;margin-bottom:16px">
                    <label>1. Chọn tài khoản nghi gian lận <span class="req">*</span></label>
                    <select name="kh">
                        <option value="">— Chọn khách hàng —</option>
                        <?php foreach ($khachHangs as $k): ?>
                            <option value="<?= e($k['ma']) ?>" <?= $maChon === $k['ma'] ? 'selected' : '' ?> <?= $k['khoa'] ? 'disabled' : '' ?>>
                                <?= e($k['ten']) ?> – <?= e($k['sdt']) ?><?= $k['khoa'] ? ' (đã khóa)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>2. Lý do khóa tài khoản <span class="req">*</span></label>
                    <textarea name="lyDo" placeholder="Ví dụ: Nghi ngờ gian lận thanh toán..."><?= e($lyDo) ?></textarea>
                </div>
                <div class="row-actions">
                    <button class="btn red" type="submit">Xác nhận khóa</button>
                    <a class="btn gray" href="trang-chu.php">Hủy</a>
                </div>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>