<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Lập phiếu xuất';

$kq   = layKetQua('phieu_xuat');   // kết quả do xu-ly-lap-phieu-xuat.php lưu lại
$ok   = $kq && $kq['ok'];
$loi  = ($kq && !$kq['ok']) ? $kq['loi'] : [];
$lyDo = $kq ? $kq['lyDo'] : '';
$rows = $kq ? $kq['rows'] : [];
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($ok): ?>
            <div class="alert success">Lập phiếu xuất thành công! Số lượng tồn kho đã được trừ.</div>
            <section class="card">
                <h2 style="margin-bottom:12px">Phiếu xuất – lý do: <?= e($lyDo) ?></h2>
                <table>
                    <thead><tr><th>Sách</th><th>Số lượng xuất</th><th>Tồn trước</th><th>Tồn sau</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr><td><b><?= e($r['ten']) ?></b></td><td>-<?= (int)$r['sl'] ?></td><td><?= (int)$r['truoc'] ?></td><td class="tag-bad"><?= (int)$r['sau'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="row-actions"><a class="btn fill" href="kho-lap-phieu-xuat.php">Lập phiếu mới</a><a class="btn" href="kho-xem-ton-kho.php">Xem tồn kho</a></div>
            </section>
        <?php else: ?>
            <?php if ($loi): ?>
                <div class="alert error">Không thể lưu phiếu xuất:
                    <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <form class="card" method="post" action="xu-ly-lap-phieu-xuat.php"><?= csrfField() ?>
                <div class="form-grid">
                    <div class="field">
                        <label>Lý do xuất kho <span class="req">*</span></label>
                        <select name="lyDo">
                            <option value="">— Chọn lý do —</option>
                            <?php foreach (['Sách hỏng', 'Sách thất lạc', 'Trả nhà xuất bản'] as $r): ?>
                                <option value="<?= e($r) ?>" <?= $lyDo === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field"><label>Ngày xuất</label><input type="date" name="ngay" value="<?= date('Y-m-d') ?>"></div>
                </div>
                <table class="table-input">
                    <thead><tr><th>Sách</th><th style="width:200px">Số lượng xuất</th></tr></thead>
                    <tbody>
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <tr>
                            <td>
                                <select name="sach[]">
                                    <option value="">— Chọn sách —</option>
                                    <?php foreach ($sachs as $s): ?><option value="<?= e($s['ma']) ?>"><?= e($s['ten']) ?> (tồn: <?= (int)$s['ton'] ?>)</option><?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="sl[]" min="1" placeholder="0"></td>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>
                <div class="row-actions">
                    <button class="btn fill" type="submit">Xác nhận xuất</button>
                    <a class="btn gray" href="trang-chu.php">Hủy</a>
                </div>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>