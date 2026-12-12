<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Xử lý đổi trả';

$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$kq = layKetQua('doi_tra');   // kết quả do xu-ly-doi-tra.php lưu lại
$yc = timTheoMa($doiTras, $ma);
if (!$yc && $kq) { $yc = $kq['yc']; }   // yêu cầu vừa xử lý xong không còn trong danh sách chờ
$loi      = $kq ? $kq['loi'] : [];
$ketQua   = $kq ? $kq['ketQua'] : '';
$nhanHang = $kq ? $kq['nhanHang'] : false;
$lyDoTc   = $kq ? $kq['lyDoTc'] : '';
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <div class="head"><h2>Yêu cầu đổi trả chờ xử lý (<?= count($doiTras) ?>)</h2></div>
            <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Mã YC</th><th>Đơn hàng</th><th>Khách hàng</th><th>Sách</th><th>Lý do</th><th>Ngày gửi</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($doiTras as $d): ?>
                    <tr class="<?= $d['ma'] === $ma ? 'chon' : '' ?>">
                        <td><?= e($d['ma']) ?></td><td>#<?= e($d['donHang']) ?></td><td><?= e($d['khach']) ?></td>
                        <td><?= e($d['sach']) ?> (x<?= (int)$d['sl'] ?>)</td><td><?= e($d['lyDo']) ?></td><td><?= e($d['ngay']) ?></td>
                        <td><a href="?ma=<?= e($d['ma']) ?>">Xem chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>

        <?php if ($yc): ?>
            <section class="card">
                <h2 style="margin-bottom:14px">Chi tiết yêu cầu <?= e($yc['ma']) ?></h2>
                <dl class="detail">
                    <dt>Khách hàng</dt><dd><?= e($yc['khach']) ?></dd>
                    <dt>Đơn hàng</dt><dd>#<?= e($yc['donHang']) ?></dd>
                    <dt>Sách đổi trả</dt><dd><?= e($yc['sach']) ?> (x<?= (int)$yc['sl'] ?>)</dd>
                    <dt>Lý do của khách</dt><dd><?= e($yc['lyDo']) ?></dd>
                    <dt>Loại yêu cầu</dt><dd><?= e($yc['loai']) ?></dd>
                </dl>

                <?php if ($ketQua === 'dongy'): ?>
                    <div class="alert success">
                        Đã đồng ý yêu cầu đổi trả. <?= $nhanHang ? 'Hệ thống đã tự động cộng ' . (int)$yc['sl'] . ' cuốn "' . e($yc['sach']) . '" vào kho.' : 'Không nhận lại hàng nên kho không thay đổi.' ?>
                        Trạng thái đã được cập nhật và đã thông báo cho khách hàng.
                    </div>
                    <div class="row-actions"><a class="btn fill" href="khachhang-xu-ly-doi-tra.php">Quay lại danh sách</a></div>
                <?php elseif ($ketQua === 'tuchoi'): ?>
                    <div class="alert info">Đã từ chối yêu cầu. Phản hồi và lý do "<?= e($lyDoTc) ?>" đã được gửi cho khách hàng.</div>
                    <div class="row-actions"><a class="btn fill" href="khachhang-xu-ly-doi-tra.php">Quay lại danh sách</a></div>
                <?php else: ?>
                    <?php if ($loi): ?><div class="alert error"><?= e(implode(' ', $loi)) ?></div><?php endif; ?>
                    <form method="post" action="xu-ly-doi-tra.php"><?= csrfField() ?><input type="hidden" name="ma" value="<?= e($yc['ma']) ?>">
                        <div class="label">Quyết định của nhân viên</div>
                        <div class="choice">
                            <label><input type="radio" name="quyetDinh" value="dongy"> Đồng ý</label>
                            <label><input type="radio" name="quyetDinh" value="tuchoi"> Từ chối</label>
                        </div>
                        <div id="khungDongY" style="display:none">
                            <label style="display:flex;gap:8px;align-items:center;font-weight:600"><input type="checkbox" name="nhanHang" style="width:auto"> Nhận lại hàng – tích để cộng vào kho</label>
                        </div>
                        <div id="khungTuChoi" class="field" style="display:none">
                            <label>Lý do từ chối <span class="req">*</span></label>
                            <textarea name="lyDoTuChoi" placeholder="Nhập lý do từ chối..."><?= e($lyDoTc) ?></textarea>
                        </div>
                        <div class="row-actions"><button class="btn fill" type="submit">Xác nhận</button><a class="btn gray" href="khachhang-xu-ly-doi-tra.php">Đóng</a></div>
                    </form>
                    <script>
                    (function () {
                        var radios = document.querySelectorAll('input[name=quyetDinh]');
                        function capNhat() {
                            var chon = document.querySelector('input[name=quyetDinh]:checked');
                            var v = chon ? chon.value : '';
                            document.getElementById('khungDongY').style.display = (v === 'dongy') ? 'block' : 'none';
                            document.getElementById('khungTuChoi').style.display = (v === 'tuchoi') ? 'flex' : 'none';
                        }
                        for (var i = 0; i < radios.length; i++) { radios[i].addEventListener('change', capNhat); }
                    })();
                    </script>
                <?php endif; ?>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>