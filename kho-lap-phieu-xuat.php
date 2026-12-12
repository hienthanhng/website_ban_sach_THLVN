<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Lập phiếu xuất';
$moTa = 'Xuất kho sách hỏng, thất lạc hoặc trả nhà xuất bản. Hệ thống kiểm tra tồn kho trước khi trừ.';

$loi = []; $ok = false; $dong = []; $lyDo = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lyDo = isset($_POST['lyDo']) ? $_POST['lyDo'] : '';
    if ($lyDo === '') { $loi[] = 'Vui lòng chọn lý do xuất kho.'; }
    $dsSach = isset($_POST['sach']) ? $_POST['sach'] : [];
    $dsSl   = isset($_POST['sl']) ? $_POST['sl'] : [];
    foreach ($dsSach as $i => $ma) {
        $sl = isset($dsSl[$i]) ? trim($dsSl[$i]) : '';
        if ($ma === '' && $sl === '') { continue; }
        if ($ma === '') { $loi[] = 'Dòng ' . ($i + 1) . ': chưa chọn sách.'; continue; }
        if (!ctype_digit($sl) || (int)$sl <= 0) { $loi[] = 'Dòng ' . ($i + 1) . ': số lượng xuất phải là số nguyên lớn hơn 0.'; continue; }
        $s = timTheoMa($sachs, $ma);
        if ((int)$sl > $s['ton']) { $loi[] = 'Không đủ số lượng tồn kho: "' . $s['ten'] . '" chỉ còn ' . $s['ton'] . ' cuốn (bạn xuất ' . (int)$sl . ').'; continue; }
        $dong[] = ['ma' => $ma, 'sl' => (int)$sl];
    }
    if (count($dong) === 0 && count($loi) === 0) { $loi[] = 'Phiếu xuất cần ít nhất một dòng sách.'; }
    if (count($loi) === 0) { $ok = true; }
}
// Các dòng hiển thị trong form (giữ lại dữ liệu đã nhập khi có lỗi). Mặc định chỉ 1 dòng.
$dongForm = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fs = isset($_POST['sach']) ? $_POST['sach'] : [];
    $fl = isset($_POST['sl']) ? $_POST['sl'] : [];
    foreach ($fs as $i => $m) { $dongForm[] = ['ma' => $m, 'sl' => isset($fl[$i]) ? $fl[$i] : '']; }
}
if (count($dongForm) === 0) { $dongForm[] = ['ma' => '', 'sl' => '']; }
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($ok): ?>
            <div class="alert success">Lập phiếu xuất thành công! Số lượng tồn kho đã được trừ.</div>
            <section class="card">
                <h2 style="margin-bottom:12px">Phiếu xuất – lý do: <?= e($lyDo) ?></h2>
                <table>
                    <thead><tr><th>Sách</th><th>Số lượng xuất</th><th>Tồn trước</th><th>Tồn sau</th></tr></thead>
                    <tbody>
                    <?php foreach ($dong as $d): $s = timTheoMa($sachs, $d['ma']); ?>
                        <tr><td><b><?= e($s['ten']) ?></b></td><td>-<?= $d['sl'] ?></td><td><?= (int)$s['ton'] ?></td><td class="tag-bad"><?= (int)$s['ton'] - $d['sl'] ?></td></tr>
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
            <form class="card" method="post" action="kho-lap-phieu-xuat.php">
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
<?php require __DIR__ . '/inc/cuoi.php'; ?>a