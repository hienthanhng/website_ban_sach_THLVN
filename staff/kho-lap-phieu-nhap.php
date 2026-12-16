<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Lập phiếu nhập';
$moTa = 'Ghi nhận sách nhập kho từ nhà cung cấp. Tồn kho được cộng thêm sau khi xác nhận.';

$kq       = layKetQua('phieu_nhap');   // kết quả do xu-ly-lap-phieu-nhap.php lưu lại
$ok       = $kq && $kq['ok'];
$loi      = ($kq && !$kq['ok']) ? $kq['loi'] : [];
$ncc      = $kq ? $kq['ncc'] : '';
$rows     = $kq ? $kq['rows'] : [];
$dongForm = ($kq && !$kq['ok'] && !empty($kq['dongForm'])) ? $kq['dongForm'] : [['ma' => '', 'sl' => '', 'dg' => '']];
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($ok): ?>
            <div class="alert success">Lập phiếu nhập thành công! Phiếu đã được lưu và tồn kho đã được cộng thêm.</div>
            <section class="card">
                <h2 style="margin-bottom:12px">Phiếu nhập – nhà cung cấp: <?= e($ncc) ?></h2>
                <table>
                    <thead><tr><th>Sách</th><th>Số lượng nhập</th><th>Tồn trước</th><th>Tồn sau</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr><td><b><?= e($r['ten']) ?></b></td><td>+<?= (int)$r['sl'] ?></td><td><?= (int)$r['truoc'] ?></td><td class="tag-ok"><?= (int)$r['sau'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="row-actions"><a class="btn fill" href="kho-lap-phieu-nhap.php">Lập phiếu mới</a><a class="btn" href="kho-xem-ton-kho.php">Xem tồn kho</a></div>
            </section>
        <?php else: ?>
            <?php if ($loi): ?>
                <div class="alert error">Không thể lưu phiếu nhập. Vui lòng điều chỉnh:
                    <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                </div>
                <?php endif; ?>
            <form class="card" method="post" action="xu-ly-lap-phieu-nhap.php"><?= csrfField() ?>
                <div class="form-grid">
                    <div class="field"><label>Nhà cung cấp <span class="req">*</span></label><input type="text" name="ncc" value="<?= e($ncc) ?>" placeholder="Ví dụ: NXB Trẻ"></div>
                    <div class="field"><label>Ngày nhập</label><input type="date" name="ngay" value="<?= date('Y-m-d') ?>"></div>
                </div>
                <table class="table-input">
                    <thead><tr><th>Sách</th><th style="width:160px">Số lượng nhập</th><th style="width:180px">Đơn giá nhập (đ)</th><th style="width:60px"></th></tr></thead>
                    <tbody id="thanBang">
                    <?php foreach ($dongForm as $df): ?>
                        <tr>
                    <td>
                        <select name="sach[]">
                            <option value="">— Chọn sách —</option>
                            <?php foreach ($sachs as $s): ?><option value="<?= e($s['ma']) ?>" <?= (string)$df['ma'] === (string)$s['ma'] ? 'selected' : '' ?>><?= e($s['ten']) ?> (tồn: <?= (int)$s['ton'] ?>)</option><?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" name="sl[]" min="1" placeholder="0" value="<?= e($df['sl']) ?>"></td>
                    <td><input type="number" name="dg[]" min="0" step="100" placeholder="Tùy chọn" value="<?= e($df['dg'] ?? '') ?>"></td>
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
                    <td><input type="number" name="dg[]" min="0" step="100" placeholder="Tùy chọn"></td>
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
                    <button class="btn fill" type="submit">Xác nhận nhập</button>
                    <a class="btn gray" href="trang-chu.php">Hủy</a>
                </div>
            </form>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>