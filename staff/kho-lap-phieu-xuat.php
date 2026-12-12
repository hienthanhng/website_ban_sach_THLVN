<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Lập phiếu xuất';
$moTa = 'Xuất kho sách hỏng, thất lạc hoặc trả nhà xuất bản. Hệ thống kiểm tra tồn kho trước khi trừ.';

$kq       = layKetQua('phieu_xuat');   // kết quả do xu-ly-lap-phieu-xuat.php lưu lại
$ok       = $kq && $kq['ok'];
$loi      = ($kq && !$kq['ok']) ? $kq['loi'] : [];
$lyDo     = $kq ? $kq['lyDo'] : '';
$rows     = $kq ? $kq['rows'] : [];
// Các dòng hiển thị trong form (giữ lại dữ liệu đã nhập khi có lỗi). Mặc định chỉ 1 dòng.
$dongForm = ($kq && !$kq['ok'] && $kq['dongForm']) ? $kq['dongForm'] : [['ma' => '', 'sl' => '']];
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
                    <thead><tr><th>Sách</th><th style="width:200px">Số lượng xuất</th><th style="width:60px"></th></tr></thead>
                    <tbody id="thanBang">
                    <?php foreach ($dongForm as $df): ?>
                        <tr>
                    <td>
                        <select name="sach[]">
                            <option value="">— Chọn sách —</option>
                            <?php foreach ($sachs as $s): ?><option value="<?= e($s['ma']) ?>" <?= $df['ma'] === $s['ma'] ? 'selected' : '' ?>><?= e($s['ten']) ?> (tồn: <?= (int)$s['ton'] ?>)</option><?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" name="sl[]" min="1" placeholder="0" value="<?= e($df['sl']) ?>"></td>
                    <td><button type="button" class="btn-xoa" title="Xóa dòng">✕</button></td>
                </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <template id="mauDong">
                    <tr>
                    <td>
                        <select name="sach[]">
                            <option value="">— Chọn sách —</option>
                            <?php foreach ($sachs as $s): ?><option value="<?= e($s['ma']) ?>"><?= e($s['ten']) ?> (tồn: <?= (int)$s['ton'] ?>)</option><?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" name="sl[]" min="1" placeholder="0"></td>
                    <td><button type="button" class="btn-xoa" title="Xóa dòng">✕</button></td>
                </tr>
                </template>
                <button type="button" class="btn" id="themDong" style="margin-top:12px">+ Thêm dòng</button>
                <script>
                    (function () {
                    var than = document.getElementById('thanBang');
                    var mau = document.getElementById('mauDong');
                    document.getElementById('themDong').addEventListener('click', function () {
                        than.appendChild(mau.content.firstElementChild.cloneNode(true));
                    });
                    than.addEventListener('click', function (e) {
                        if (!e.target.classList.contains('btn-xoa')) { return; }
                        var tr = e.target.closest('tr');
                        if (than.rows.length > 1) { tr.remove(); }
                        else { tr.querySelector('select').value = ''; tr.querySelector('input').value = ''; }
                    });
                })();
                </script>
                <div class="row-actions">
                    <button class="btn fill" type="submit">Xác nhận xuất</button>
                    <a class="btn gray" href="trang-chu.php">Hủy</a>
                </div>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>