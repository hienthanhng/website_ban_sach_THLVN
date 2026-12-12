<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Lập phiếu kiểm kê';

$kq   = layKetQua('kiem_ke');   // kết quả do xu-ly-lap-phieu-kiem-ke.php lưu lại
$buoc = $kq ? $kq['buoc'] : 'nhap';
$loi  = $kq ? $kq['loi'] : [];
$thuc = $kq ? $kq['thuc'] : [];
$tt   = $kq ? $kq['tt'] : [];
$chenhLech = tinhChenhLech($sachs, $thuc);
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($loi): ?>
            <div class="alert error">Số liệu chưa hợp lệ, vui lòng nhập lại:
                <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <?php if ($buoc === 'nhap'): ?>
            <form class="card" method="post" action="xu-ly-lap-phieu-kiem-ke.php"><?= csrfField() ?>
                <table class="table-input">
                    <thead><tr><th>Mã</th><th>Tên sách</th><th>Số lượng trên hệ thống</th><th style="width:200px">Số lượng thực tế</th></tr></thead>
                    <tbody>
                    <?php foreach ($sachs as $s): ?>
                        <tr>
                            <td><?= e($s['ma']) ?></td><td><b><?= e($s['ten']) ?></b></td><td><?= (int)$s['ton'] ?></td>
                            <td><input type="number" min="0" name="tt[<?= e($s['ma']) ?>]" value="<?= isset($tt[$s['ma']]) ? e($tt[$s['ma']]) : '' ?>" placeholder="Đếm thực tế"></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="row-actions">
                    <button class="btn fill" type="submit" name="hanhDong" value="tinh">Tính chênh lệch</button>
                    <a class="btn gray" href="trang-chu.php">Hủy</a>
                </div>
            </form>

        <?php elseif ($buoc === 'xem'): ?>
            <form class="card" method="post" action="xu-ly-lap-phieu-kiem-ke.php"><?= csrfField() ?>
                <h2 style="margin-bottom:12px">Bảng chênh lệch</h2>
                <table>
                    <thead><tr><th>Tên sách</th><th>Hệ thống</th><th>Thực tế</th><th>Chênh lệch</th></tr></thead>
                    <tbody>
                    <?php foreach ($sachs as $s): $cl = $chenhLech[$s['ma']]; ?>
                        <tr>
                            <td><b><?= e($s['ten']) ?></b></td><td><?= (int)$s['ton'] ?></td><td><?= $thuc[$s['ma']] ?></td>
                            <td class="<?= $cl < 0 ? 'tag-bad' : ($cl > 0 ? 'tag-ok' : 'muted') ?>"><?= $cl > 0 ? '+' . $cl : $cl ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php foreach ($sachs as $s): ?>
                    <input type="hidden" name="tt[<?= e($s['ma']) ?>]" value="<?= $thuc[$s['ma']] ?>">
                <?php endforeach; ?>
                <div class="row-actions">
                    <button class="btn fill" type="submit" name="hanhDong" value="xacnhan">Xác nhận kiểm kê</button>
                    <a class="btn gray" href="kho-lap-phieu-kiem-ke.php">Nhập lại</a>
                </div>
            </form>

        <?php else: ?>
            <div class="alert success">Lập phiếu kiểm kê thành công! Tồn kho đã được cập nhật theo số lượng thực tế.</div>
            <section class="card">
                <dl class="detail">
                    <dt>Người lập phiếu</dt><dd><?= e($nhanVien['ten']) ?></dd>
                    <dt>Thời điểm</dt><dd><?= date('H:i d/m/Y') ?></dd>
                </dl>
                <table>
                    <thead><tr><th>Tên sách</th><th>Tồn kho mới</th></tr></thead>
                    <tbody><?php foreach ($sachs as $s): ?><tr><td><?= e($s['ten']) ?></td><td><b><?= $thuc[$s['ma']] ?></b></td></tr><?php endforeach; ?></tbody>
                </table>
                <div class="row-actions"><a class="btn fill" href="kho-xem-ton-kho.php">Xem tồn kho</a></div>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>