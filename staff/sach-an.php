<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Ẩn sách';

$ma = isset($_GET['ma']) ? $_GET['ma'] : '';
$s = timTheoMa($sachs, $ma);
$kq = layKetQua('an_sach');   // kết quả do xu-ly-an-sach.php lưu lại
$ketQua = $kq ? $kq['kq'] : '';
require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <div class="head"><h2>Chọn sách cần ẩn</h2></div>
            <div style="overflow-x:auto">
            <table>
                <thead><tr><th>Mã</th><th>Tên sách</th><th>Tác giả</th><th>Tồn kho</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($sachs as $b): if ($b['trangThai'] === 'an') { continue; } ?>
                    <tr class="<?= $b['ma'] === $ma ? 'chon' : '' ?>">
                        <td><?= e($b['ma']) ?></td><td><b><?= e($b['ten']) ?></b></td><td><?= e($b['tacGia']) ?></td><td><?= (int)$b['ton'] ?></td>
                        <td><a href="?ma=<?= e($b['ma']) ?>">Ẩn sách</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </section>

        <?php if ($s): ?>
            <section class="card">
                <?php if ($ketQua === 'an'): ?>
                    <div class="alert success">Ẩn sách thành công! "<?= e($s['ten']) ?>" đã được chuyển sang trạng thái ẩn.</div>
                    <div class="row-actions"><a class="btn fill" href="sach-an.php">Ẩn sách khác</a></div>
                <?php elseif ($ketQua === 'huy'): ?>
                    <div class="alert info">Đã đóng hộp thoại. Dữ liệu sách không bị thay đổi.</div>
                    <div class="row-actions"><a class="btn fill" href="sach-an.php">Quay lại</a></div>
                <?php else: ?>
                    <h2 style="margin-bottom:8px">Xác nhận ẩn sách</h2>
                    <p>Bạn có chắc muốn ẩn sách <b>"<?= e($s['ten']) ?>"</b> không? Sách sẽ không còn hiển thị cho khách hàng.</p>
                    <form method="post" action="xu-ly-an-sach.php" class="row-actions"><?= csrfField() ?><input type="hidden" name="ma" value="<?= e($ma) ?>">
                        <button class="btn red" type="submit" name="hanhDong" value="xacnhan">Xác nhận</button>
                        <button class="btn gray" type="submit" name="hanhDong" value="huy">Hủy</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>