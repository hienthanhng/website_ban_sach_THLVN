<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Hỗ trợ và tư vấn';
$moTa = 'Trả lời thắc mắc của khách hàng và đề xuất các đầu sách phù hợp.';

$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$yc = timTheoMa($hoTros, $ma);
$loi = []; $ketQua = ''; $noiDung = ''; $chon = [];
if ($yc && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = isset($_POST['hanhDong']) ? $_POST['hanhDong'] : '';
    $noiDung = trim(isset($_POST['noiDung']) ? $_POST['noiDung'] : '');
    $chon = isset($_POST['sach']) ? $_POST['sach'] : [];
    if ($hanhDong === 'ghinho') {
        $ketQua = 'ghinho';
    } else {
        if ($noiDung === '') { $loi[] = 'Vui lòng nhập nội dung tư vấn.'; }
        if (count($chon) === 0) { $loi[] = 'Vui lòng chọn ít nhất một sách đề xuất (hoặc chọn "Chưa tìm thấy sách phù hợp").'; }
        if (count($loi) === 0) { $ketQua = 'gui'; }
    }
}
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <div class="head"><h2>Yêu cầu hỗ trợ chưa phản hồi (<?= count($hoTros) ?>)</h2></div>
            <table>
                <thead><tr><th>Mã</th><th>Khách hàng</th><th>Nội dung</th><th>Ngày gửi</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($hoTros as $h): ?>
                    <tr class="<?= $h['ma'] === $ma ? 'chon' : '' ?>">
                        <td><?= e($h['ma']) ?></td><td><?= e($h['khach']) ?></td><td><?= e($h['noiDung']) ?></td><td><?= e($h['ngay']) ?></td>
                        <td><a href="?ma=<?= e($h['ma']) ?>">Tư vấn</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <?php if ($yc): ?>
            <section class="card">
                <h2 style="margin-bottom:6px">Tư vấn cho <?= e($yc['khach']) ?></h2>
                <p class="muted" style="margin-top:0">“<?= e($yc['noiDung']) ?>”</p>

                <?php if ($ketQua === 'gui'): ?>
                    <div class="alert success">Đã gửi phản hồi và danh sách sách đề xuất tới khách hàng <?= e($yc['khach']) ?>.</div>
                    <p><b>Sách đề xuất:</b></p>
                    <ul><?php foreach ($chon as $m): $s = timTheoMa($sachs, $m); if ($s): ?><li><?= e($s['ten']) ?> – <?= e($s['tacGia']) ?></li><?php endif; endforeach; ?></ul>
                    <div class="row-actions"><a class="btn fill" href="khachhang-ho-tro-tu-van.php">Quay lại danh sách</a></div>
                <?php elseif ($ketQua === 'ghinho'): ?>
                    <div class="alert info">Chưa tìm thấy sách phù hợp. Đã ghi nhận thông tin để phản hồi cho khách hàng sau.</div>
                    <div class="row-actions"><a class="btn fill" href="khachhang-ho-tro-tu-van.php">Quay lại danh sách</a></div>
                <?php else: ?>
                    <?php if ($loi): ?>
                        <div class="alert error"><ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="field" style="margin-bottom:16px">
                            <label>Nội dung tư vấn <span class="req">*</span></label>
                            <textarea name="noiDung" placeholder="Nhập nội dung trả lời khách hàng..."><?= e($noiDung) ?></textarea>
                        </div>
                        <div class="field">
                            <label>Tìm và chọn sách đề xuất</label>
                            <input type="text" id="timSach" placeholder="Gõ tên sách hoặc tác giả để lọc...">
                            <div class="chk-list" id="dsSach">
                                <?php foreach ($sachs as $s): ?>
                                    <label>
                                        <input type="checkbox" name="sach[]" value="<?= e($s['ma']) ?>" <?= in_array($s['ma'], $chon, true) ? 'checked' : '' ?>>
                                        <span><?= e($s['ten']) ?><small><?= e($s['tacGia']) ?> – <?= tien($s['gia']) ?></small></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="row-actions">
                            <button class="btn fill" type="submit" name="hanhDong" value="gui">Gửi phản hồi</button>
                            <button class="btn gray" type="submit" name="hanhDong" value="ghinho">Chưa tìm thấy sách phù hợp – ghi nhận phản hồi sau</button>
                        </div>
                    </form>
                    <script>
                    document.getElementById('timSach').addEventListener('input', function () {
                        var tu = this.value.toLowerCase();
                        var ds = document.querySelectorAll('#dsSach label');
                        for (var i = 0; i < ds.length; i++) {
                            ds[i].style.display = ds[i].textContent.toLowerCase().indexOf(tu) !== -1 ? 'flex' : 'none';
                        }
                    });
                    </script>
                <?php endif; ?>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>