<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Lập phiếu xuất';
$moTa = 'Xuất kho sách hỏng, thất lạc hoặc trả nhà xuất bản. Hệ thống kiểm tra tồn kho trước khi trừ.';

$kq         = layKetQua('phieu_xuat');
$ok         = $kq && $kq['ok'];
$maPhieuMoi = $kq ? (int)($kq['maPhieu'] ?? 0) : 0;
$loi        = ($kq && !$kq['ok']) ? $kq['loi'] : [];
$lyDo       = $kq ? $kq['lyDo'] : '';
$rows       = $kq ? $kq['rows'] : [];
$dongForm   = ($kq && !$kq['ok'] && $kq['dongForm']) ? $kq['dongForm'] : [['ma' => '', 'sl' => '']];

$kqHuy         = layKetQua('huy_phieu_xuat');
$huyOk         = $kqHuy && $kqHuy['ok'];
$huyLoi        = ($kqHuy && !$kqHuy['ok']) ? $kqHuy['loi'] : '';
$moFormHuy     = ($kqHuy && !$kqHuy['ok']);
$maPhieuHuyCu  = $kqHuy ? ($kqHuy['maPhieu'] ?? '') : '';
$ngayHuyCu     = ($kqHuy && !empty($kqHuy['ngayHuy'])) ? $kqHuy['ngayHuy'] : date('Y-m-d');
$lyDoHuyCu     = $kqHuy ? ($kqHuy['lyDoHuy'] ?? '') : '';
$chiTietHuy    = ($huyOk && !empty($kqHuy['chiTiet'])) ? $kqHuy['chiTiet'] : [];

$dsPhieuGanDay = layPhieuKhoGanDay($conn, 'xuat kho', 15);
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($huyOk && $chiTietHuy): ?>
            <div class="alert success">
                Đã hủy phiếu xuất <b>#<?= (int)$chiTietHuy['maPhieu'] ?></b> thành công và hoàn tác cộng lại tồn kho!
                (Ngày hủy: <?= e(date('d/m/Y', strtotime($chiTietHuy['ngayHuy']))) ?> · Lý do: <?= e($chiTietHuy['lyDoHuy']) ?>)
            </div>
            <section class="card">
                <h2 style="margin-bottom:12px">Chi tiết hoàn tác phiếu xuất #<?= (int)$chiTietHuy['maPhieu'] ?></h2>
                <div style="overflow-x:auto">
                    <table>
                        <thead><tr><th>Mã phiếu</th><th>Sách</th><th>Tồn trước hủy</th><th>Hoàn tác</th><th>Tồn sau hủy</th></tr></thead>
                        <tbody>
                        <?php foreach ($chiTietHuy['rows'] as $r): ?>
                            <tr>
                                <td><b>#<?= (int)$chiTietHuy['maPhieu'] ?></b></td>
                                <td><b><?= e($r['ten']) ?></b></td>
                                <td><?= (int)$r['truoc'] ?></td>
                                <td>+<?= (int)$r['sl'] ?></td>
                                <td class="tag-ok"><?= (int)$r['sau'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php elseif ($huyLoi !== ''): ?>
            <div class="alert error"><?= e($huyLoi) ?></div>
        <?php endif; ?>

        <!-- Khung form hủy phiếu xuất (mở khi bấm nút "Hủy lập phiếu" ở góc trên bên phải) -->
        <section class="card" id="khungHuyPhieu"<?= $moFormHuy ? '' : ' hidden' ?>>
            <div class="head">
                <h2>Hủy phiếu xuất kho</h2>
                <button type="button" class="btn gray btn-sm" id="btnDongHuyPhieu">Đóng</button>
            </div>
            <form method="post" action="xu-ly-lap-phieu-xuat.php">
                <?= csrfField() ?>
                <input type="hidden" name="hanhDong" value="huy_phieu">
                <div class="form-grid">
                    <div class="field">
                        <label for="maPhieuHuy">Mã phiếu cần hủy <span class="req">*</span></label>
                        <input type="text" id="maPhieuHuy" name="maPhieu" value="<?= e($maPhieuHuyCu) ?>" placeholder="Ví dụ: 2 hoặc #2" required>
                    </div>
                    <div class="field">
                        <label for="ngayHuy">Ngày hủy phiếu <span class="req">*</span></label>
                        <input type="date" id="ngayHuy" name="ngayHuy" value="<?= e($ngayHuyCu) ?>" required>
                    </div>
                </div>
                <div class="field">
                    <label for="lyDoHuy">Lý do hủy phiếu <span class="req">*</span></label>
                    <textarea id="lyDoHuy" name="lyDoHuy" maxlength="500" placeholder="Nhập rõ lý do hủy phiếu xuất..." required><?= e($lyDoHuyCu) ?></textarea>
                </div>
                <div class="row-actions">
                    <button class="btn red" type="submit" onclick="return confirm('Xác nhận hủy phiếu xuất này và cộng lại tồn kho?');">Xác nhận hủy phiếu</button>
                </div>
            </form>
        </section>

        <?php if ($ok): ?>
            <div class="alert success">Lập phiếu xuất <b>#<?= $maPhieuMoi ?></b> thành công! Số lượng tồn kho đã được trừ.</div>
            <section class="card">
                <div class="head">
                    <h2>Phiếu xuất #<?= $maPhieuMoi ?> – lý do: <?= e($lyDo) ?></h2>
                    <button type="button" class="btn red btn-sm btn-mo-huy" data-ma="<?= $maPhieuMoi ?>">Hủy lập phiếu</button>
                </div>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Mã phiếu</th>
                                <th>Sách</th>
                                <th>Tồn trước</th>
                                <th>Số lượng xuất</th>
                                <th>Tồn sau</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><b>#<?= $maPhieuMoi ?></b></td>
                                <td><b><?= e($r['ten']) ?></b></td>
                                <td><?= (int)$r['truoc'] ?></td>
                                <td>-<?= (int)$r['sl'] ?></td>
                                <td class="tag-bad"><?= (int)$r['sau'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="row-actions"><a class="btn fill" href="kho-lap-phieu-xuat.php">Lập phiếu mới</a><a class="btn" href="kho-xem-ton-kho.php">Xem tồn kho</a></div>
            </section>
        <?php else: ?>
            <?php if ($loi): ?>
                <div class="alert error">Không thể lưu phiếu xuất:
                    <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <section class="card">
                <div class="head">
                    <h2>Thông tin phiếu xuất mới</h2>
                    <button type="button" class="btn red btn-sm btn-mo-huy">Hủy lập phiếu</button>
                </div>
                <form method="post" action="xu-ly-lap-phieu-xuat.php"><?= csrfField() ?>
                    <input type="hidden" name="hanhDong" value="lap">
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
                    <div class="row-actions">
                        <button class="btn fill" type="submit">Xác nhận xuất</button>
                        <a class="btn gray" href="trang-chu.php">Hủy</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <?php if ($dsPhieuGanDay): ?>
            <section class="card">
                <details>
                    <summary style="cursor:pointer;font-weight:700;color:var(--primary-dark)">
                        Tra cứu mã phiếu xuất gần đây (<?= count($dsPhieuGanDay) ?>)
                    </summary>
                    <div style="overflow-x:auto;margin-top:12px">
                        <table>
                            <thead><tr><th>Mã phiếu</th><th>Ngày lập</th><th>Lý do</th><th>Tổng SL</th><th>Trạng thái</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($dsPhieuGanDay as $p):
                                $daHuy = strpos((string)$p['GhiChu'], '[DA HUY]') !== false;
                                $ganDon = !empty($p['MaDonHang']);
                            ?>
                                <tr>
                                    <td><b>#<?= (int)$p['MaPhieu'] ?></b></td>
                                    <td><?= e(dinhDangNgay($p['NgayLap'])) ?></td>
                                    <td><?= e($p['LyDo'] ?? '—') ?><?= $ganDon ? ' (Đơn #' . (int)$p['MaDonHang'] . ')' : '' ?></td>
                                    <td><?= (int)$p['TongSL'] ?></td>
                                    <td>
                                        <span class="badge <?= $daHuy ? 'danger' : 'ok' ?>"><?= $daHuy ? 'Đã hủy' : 'Hiệu lực' ?></span>
                                        <?php if ($daHuy && $p['GhiChu']): ?><span class="sub-meta"><?= e($p['GhiChu']) ?></span><?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!$daHuy && !$ganDon): ?>
                                            <button type="button" class="btn red btn-sm btn-mo-huy" data-ma="<?= (int)$p['MaPhieu'] ?>">Hủy</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
        <?php endif; ?>

        <script>
        (function () {
            var than = document.getElementById('thanBang');
            var mau  = document.getElementById('mauDong');
            var them = document.getElementById('themDong');
            if (them && than && mau) {
                them.addEventListener('click', function () {
                    than.appendChild(mau.content.firstElementChild.cloneNode(true));
                });
                than.addEventListener('click', function (e) {
                    if (!e.target.classList.contains('btn-xoa')) { return; }
                    var tr = e.target.closest('tr');
                    if (than.rows.length > 1) { tr.remove(); }
                    else { tr.querySelector('select').value = ''; tr.querySelector('input').value = ''; }
                });
            }

            var khungHuy = document.getElementById('khungHuyPhieu');
            var inpMa    = document.getElementById('maPhieuHuy');
            var btnDong  = document.getElementById('btnDongHuyPhieu');
            document.querySelectorAll('.btn-mo-huy').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (!khungHuy) return;
                    var ma = btn.getAttribute('data-ma');
                    if (ma && inpMa) { inpMa.value = ma; }
                    khungHuy.hidden = false;
                    khungHuy.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (inpMa) inpMa.focus();
                });
            });
            if (btnDong && khungHuy) {
                btnDong.addEventListener('click', function () { khungHuy.hidden = true; });
            }
        })();
        </script>
<?php require __DIR__ . '/inc/cuoi.php'; ?>
