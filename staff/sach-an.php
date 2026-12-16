<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Ẩn / hiện sách';
$moTa   = 'Ẩn sách ngừng kinh doanh khỏi trang bán hàng hoặc hiển thị lại sách đang ẩn.';

$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$s  = timTheoMa($sachs, $ma);
$kq = layKetQua('an_sach');   // kết quả do xu-ly-an-sach.php lưu lại
$ketQua = $kq ? $kq['kq'] : '';
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <div class="head"><h2>Danh sách sách</h2></div>
            <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Mã</th><th>Tên sách</th><th>Tác giả</th><th>Tồn kho</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($sachs as $b): $dangAn = $b['trangThai'] === 'an'; ?>
                    <tr class="<?= $b['ma'] === $ma ? 'chon' : '' ?>">
                        <td>#<?= e($b['ma']) ?></td><td><b><?= e($b['ten']) ?></b></td><td><?= e($b['tacGia']) ?></td><td><?= (int)$b['ton'] ?></td>
                        <td><span class="badge <?= $dangAn ? 'danger' : 'ok' ?>"><?= $dangAn ? 'Đang ẩn' : 'Đang hiển thị' ?></span></td>
                        <td><a href="?ma=<?= e($b['ma']) ?>"><?= $dangAn ? 'Hiện lại' : 'Ẩn sách' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>

        <?php if ($s): $dangAn = $s['trangThai'] === 'an'; ?>
            <section class="card">
                <?php if ($ketQua === 'an'): ?>
                    <div class="alert success">Ẩn sách thành công! "<?= e($s['ten']) ?>" đã được chuyển sang trạng thái ẩn.</div>
                    <div class="row-actions"><a class="btn fill" href="sach-an.php">Quay lại danh sách</a></div>
                <?php elseif ($ketQua === 'hien'): ?>
                    <div class="alert success">Đã hiển thị lại sách "<?= e($s['ten']) ?>" cho khách hàng!</div>
                    <div class="row-actions"><a class="btn fill" href="sach-an.php">Quay lại danh sách</a></div>
                <?php elseif ($ketQua === 'huy'): ?>
                    <div class="alert info">Đã đóng hộp thoại. Dữ liệu sách không bị thay đổi.</div>
                    <div class="row-actions"><a class="btn fill" href="sach-an.php">Quay lại</a></div>
                <?php elseif ($dangAn): ?>
                    <h2 style="margin-bottom:8px">Xác nhận hiển thị lại sách</h2>
                    <p>Bạn muốn mở bán lại sách <b>"<?= e($s['ten']) ?>"</b>? (Lưu ý: sách vẫn cần được quản trị viên duyệt mới hiển thị cho khách.)</p>
                    <form method="post" action="xu-ly-an-sach.php" class="row-actions"><?= csrfField() ?><input type="hidden" name="ma" value="<?= e($ma) ?>">
                        <button class="btn fill" type="submit" name="hanhDong" value="hien">Xác nhận hiện lại</button>
                        <button class="btn gray" type="submit" name="hanhDong" value="huy">Hủy</button>
                    </form>
                <?php else: ?>
                    <h2 style="margin-bottom:8px">Xác nhận ẩn sách</h2>
                    <p>Bạn có chắc muốn ẩn sách <b>"<?= e($s['ten']) ?>"</b> không? Sách sẽ không còn hiển thị cho khách hàng.</p>
                    <form method="post" action="xu-ly-an-sach.php" class="row-actions"><?= csrfField() ?><input type="hidden" name="ma" value="<?= e($ma) ?>">
                        <button class="btn red" type="submit" name="hanhDong" value="xacnhan">Xác nhận ẩn</button>
                        <button class="btn gray" type="submit" name="hanhDong" value="huy">Hủy</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>
