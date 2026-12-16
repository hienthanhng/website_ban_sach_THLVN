<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Khóa / mở khóa tài khoản khách hàng';
$moTa   = 'Tìm kiếm khách hàng theo tên, email, số điện thoại hoặc ID để khóa (kèm lý do) hoặc mở khóa tài khoản.';

$kq       = layKetQua('khoa_tai_khoan');   // kết quả do xu-ly-khoa-tai-khoan.php lưu lại
$ok       = $kq && $kq['ok'];
$hdKq     = $kq['hanhDong'] ?? 'khoa';
$loi      = ($kq && !$kq['ok']) ? $kq['loi'] : [];
$khachKq  = $kq ? $kq['khach'] : null;
$lyDoCu   = $kq ? $kq['lyDo'] : '';
$maChon   = $kq ? $kq['maChon'] : '';

$q         = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$trangThai = is_string($_GET['trangThai'] ?? null) ? $_GET['trangThai'] : '';
if (!in_array($trangThai, ['', 'hoat_dong', 'bi_khoa'], true)) {
    $trangThai = '';
}

$qId = ltrim($q, '#');
$dsHienThi = array_values(array_filter($khachHangs, function ($k) use ($q, $qId, $trangThai) {
    if ($trangThai === 'hoat_dong' && $k['khoa']) {
        return false;
    }
    if ($trangThai === 'bi_khoa' && !$k['khoa']) {
        return false;
    }
    if ($q === '') {
        return true;
    }
    return mb_stripos($k['ten'], $q) !== false
        || mb_stripos($k['email'], $q) !== false
        || mb_stripos($k['tenDangNhap'], $q) !== false
        || strpos($k['sdt'], $q) !== false
        || $k['ma'] === $qId
        || strpos($k['ma'], $qId) !== false;
}));

$tongKhach    = count($khachHangs);
$soBiKhoa     = count(array_filter($khachHangs, fn($k) => $k['khoa']));
$soHoatDong   = $tongKhach - $soBiKhoa;

require __DIR__ . '/inc/dau.php';
?>
        <?php if ($ok && $khachKq): ?>
            <div class="alert success">
                <?php if ($hdKq === 'mo'): ?>
                    Đã mở khóa tài khoản <b><?= e($khachKq['ten']) ?> (#<?= e($khachKq['ma']) ?>)</b> thành công!
                <?php else: ?>
                    Đã khóa tài khoản <b><?= e($khachKq['ten']) ?> (#<?= e($khachKq['ma']) ?>)</b>. Lý do: "<?= e($lyDoCu) ?>".
                <?php endif; ?>
            </div>
        <?php elseif ($loi): ?>
            <div class="alert error">Chưa thể cập nhật trạng thái tài khoản:
                <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <!-- Thanh tìm kiếm khách hàng -->
        <section class="card">
            <form method="get" class="staff-search-bar">
                <div class="field">
                    <label for="tim-khach">Tìm kiếm khách hàng</label>
                    <input type="text" id="tim-khach" name="q" value="<?= e($q) ?>"
                           placeholder="Nhập tên, email, số điện thoại, tên đăng nhập hoặc ID khách hàng...">
                </div>
                <div class="field">
                    <label for="loc-tt">Trạng thái</label>
                    <select id="loc-tt" name="trangThai">
                        <option value="">Tất cả trạng thái</option>
                        <option value="hoat_dong" <?= $trangThai === 'hoat_dong' ? 'selected' : '' ?>>Đang hoạt động</option>
                        <option value="bi_khoa" <?= $trangThai === 'bi_khoa' ? 'selected' : '' ?>>Đã khóa</option>
                    </select>
                </div>
                <button class="btn fill" type="submit">Tìm kiếm</button>
                <?php if ($q !== '' || $trangThai !== ''): ?>
                    <a class="btn gray" href="khachhang-khoa-tai-khoan.php">Xóa lọc</a>
                <?php endif; ?>
            </form>
        </section>

        <!-- Danh sách khách hàng -->
        <section class="card">
            <div class="head" style="flex-wrap:wrap;gap:10px">
                <h2>Danh sách khách hàng (<?= count($dsHienThi) ?>)</h2>
                <div class="summary-pills">
                    <span>Tổng: <strong><?= $tongKhach ?></strong></span>
                    <span>Đang hoạt động: <strong><?= $soHoatDong ?></strong></span>
                    <span>Đã khóa: <strong><?= $soBiKhoa ?></strong></span>
                </div>
            </div>

            <?php if (!$dsHienThi): ?>
                <div class="alert info">Không tìm thấy khách hàng nào phù hợp với tiêu chí tìm kiếm.</div>
            <?php else: ?>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Khách hàng</th>
                                <th>Email / SĐT</th>
                                <th>Trạng thái</th>
                                <th style="min-width:290px">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($dsHienThi as $k):
                            $laDongLoi = !$ok && $maChon === $k['ma'];
                        ?>
                            <tr class="<?= $laDongLoi ? 'chon' : '' ?>">
                                <td><b>#<?= e($k['ma']) ?></b></td>
                                <td>
                                    <b><?= e($k['ten']) ?></b>
                                    <span class="sub-meta">@<?= e($k['tenDangNhap']) ?></span>
                                </td>
                                <td>
                                    <div><?= e($k['email']) ?></div>
                                    <span class="sub-meta"><?= e($k['sdt'] !== '' ? $k['sdt'] : 'Chưa có SĐT') ?></span>
                                </td>
                                <td>
                                    <?php if ($k['khoa']): ?>
                                        <span class="badge danger">Đã khóa</span>
                                        <?php if ($k['lyDoKhoa'] !== ''): ?>
                                            <div class="lock-reason">Lý do: <?= e($k['lyDoKhoa']) ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge ok">Đang hoạt động</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($k['khoa']): ?>
                                        <form method="post" action="xu-ly-khoa-tai-khoan.php" class="staff-unlock-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="hanhDong" value="mo">
                                            <input type="hidden" name="kh" value="<?= e($k['ma']) ?>">
                                            <input type="hidden" name="q" value="<?= e($q) ?>">
                                            <input type="hidden" name="trangThai" value="<?= e($trangThai) ?>">
                                            <button class="btn green btn-sm" type="submit"
                                                    onclick="return confirm('Xác nhận mở khóa tài khoản #<?= e($k['ma']) ?>?');">
                                                Mở khóa
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="xu-ly-khoa-tai-khoan.php" class="staff-lock-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="hanhDong" value="khoa">
                                            <input type="hidden" name="kh" value="<?= e($k['ma']) ?>">
                                            <input type="hidden" name="q" value="<?= e($q) ?>">
                                            <input type="hidden" name="trangThai" value="<?= e($trangThai) ?>">
                                            <input type="text" name="lyDo"
                                                   value="<?= $laDongLoi ? e($lyDoCu) : '' ?>"
                                                   placeholder="Nhập lý do khóa..." maxlength="500" required
                                                   aria-label="Lý do khóa tài khoản #<?= e($k['ma']) ?>">
                                            <button class="btn red btn-sm" type="submit">Khóa</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
<?php require __DIR__ . '/inc/cuoi.php'; ?>
