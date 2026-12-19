<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Lập phiếu nhập';
$moTa = 'Ghi nhận sách nhập kho từ nhà cung cấp. Tồn kho được cộng thêm sau khi xác nhận.';

$kq            = layKetQua('phieu_nhap');
$ok            = $kq && !empty($kq['ok']);
$buoc          = $kq ? ($kq['buoc'] ?? ($ok ? 'xong' : 'nhap')) : 'nhap';
$maPhieuMoi    = $kq ? (int)($kq['maPhieu'] ?? 0) : 0;
$loi           = ($kq && !$ok) ? ($kq['loi'] ?? []) : [];
$canhBaoGia    = ($kq && $buoc === 'xac_nhan_gia') ? ($kq['canhBaoGia'] ?? []) : [];
$ncc           = $kq ? ($kq['ncc'] ?? '') : '';
$ngay          = ($kq && !empty($kq['ngay'])) ? $kq['ngay'] : date('Y-m-d');
$rows          = $kq ? ($kq['rows'] ?? []) : [];
$tongTienPhieu = $kq ? (float)($kq['tongTienPhieu'] ?? 0) : 0.0;
$dongForm      = ($kq && !$ok && !empty($kq['dongForm'])) ? $kq['dongForm'] : [['ma' => '', 'sl' => '', 'dg' => '']];

$kqHuy         = layKetQua('huy_phieu_nhap');
$huyOk         = $kqHuy && $kqHuy['ok'];
$huyLoi        = ($kqHuy && !$kqHuy['ok']) ? $kqHuy['loi'] : '';
$moFormHuy     = ($kqHuy && !$kqHuy['ok']);
$maPhieuHuyCu  = $kqHuy ? ($kqHuy['maPhieu'] ?? '') : '';
$ngayHuyCu     = ($kqHuy && !empty($kqHuy['ngayHuy'])) ? $kqHuy['ngayHuy'] : date('Y-m-d');
$lyDoHuyCu     = $kqHuy ? ($kqHuy['lyDoHuy'] ?? '') : '';
$chiTietHuy    = ($huyOk && !empty($kqHuy['chiTiet'])) ? $kqHuy['chiTiet'] : [];

$dsPhieuGanDay = layPhieuKhoGanDay($conn, 'nhap kho', 15);
require __DIR__ . '/inc/dau.php';
?>
        <?php if ($huyOk && $chiTietHuy): ?>
            <div class="alert success">
                Đã hủy phiếu nhập <b>#<?= (int)$chiTietHuy['maPhieu'] ?></b> thành công và hoàn tác tồn kho!
                (Ngày hủy: <?= e(date('d/m/Y', strtotime($chiTietHuy['ngayHuy']))) ?> · Lý do: <?= e($chiTietHuy['lyDoHuy']) ?>)
            </div>
            <section class="card">
                <h2 style="margin-bottom:12px">Chi tiết hoàn tác phiếu nhập #<?= (int)$chiTietHuy['maPhieu'] ?></h2>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr><th>Mã phiếu</th><th>Sách</th><th>Tồn trước hủy</th><th>Hoàn tác</th><th>Tồn sau hủy</th><th>Tổng tiền</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($chiTietHuy['rows'] as $r): ?>
                            <tr>
                                <td><b>#<?= (int)$chiTietHuy['maPhieu'] ?></b></td>
                                <td><b><?= e($r['ten']) ?></b></td>
                                <td><?= (int)$r['truoc'] ?></td>
                                <td>-<?= (int)$r['sl'] ?></td>
                                <td class="tag-bad"><?= (int)$r['sau'] ?></td>
                                <td class="money"><?= tien($r['thanhTien']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="right"><b>Tổng tiền phiếu đã hủy</b></td>
                                <td class="money"><b><?= tien($chiTietHuy['tongTien']) ?></b></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        <?php elseif ($huyLoi !== ''): ?>
            <div class="alert error"><?= e($huyLoi) ?></div>
        <?php endif; ?>

        <!-- Khung form hủy phiếu nhập (mở khi bấm nút "Hủy lập phiếu" ở góc trên bên phải) -->
        <section class="card" id="khungHuyPhieu"<?= $moFormHuy ? '' : ' hidden' ?>>
            <div class="head">
                <h2>Hủy phiếu nhập kho</h2>
                <button type="button" class="btn gray btn-sm" id="btnDongHuyPhieu">Đóng</button>
            </div>
            <form method="post" action="xu-ly-lap-phieu-nhap.php">
                <?= csrfField() ?>
                <input type="hidden" name="hanhDong" value="huy_phieu">
                <div class="form-grid">
                    <div class="field">
                        <label for="maPhieuHuy">Mã phiếu cần hủy <span class="req">*</span></label>
                        <input type="text" id="maPhieuHuy" name="maPhieu" value="<?= e($maPhieuHuyCu) ?>" placeholder="Ví dụ: 1 hoặc #1" required>
                    </div>
                    <div class="field">
                        <label for="ngayHuy">Ngày hủy phiếu <span class="req">*</span></label>
                        <input type="date" id="ngayHuy" name="ngayHuy" value="<?= e($ngayHuyCu) ?>" required>
                    </div>
                </div>
                <div class="field">
                    <label for="lyDoHuy">Lý do hủy phiếu <span class="req">*</span></label>
                    <textarea id="lyDoHuy" name="lyDoHuy" maxlength="500" placeholder="Nhập rõ lý do hủy phiếu nhập..." required><?= e($lyDoHuyCu) ?></textarea>
                </div>
                <div class="row-actions">
                    <button class="btn red" type="submit" onclick="return confirm('Xác nhận hủy phiếu nhập này và trừ lại tồn kho?');">Xác nhận hủy phiếu</button>
                </div>
            </form>
        </section>

        <?php if ($ok): ?>
            <div class="alert success">Lập phiếu nhập <b>#<?= $maPhieuMoi ?></b> thành công! Phiếu đã được lưu và tồn kho đã được cộng thêm.</div>
            <section class="card">
                <div class="head">
                    <h2>Phiếu nhập #<?= $maPhieuMoi ?> – nhà cung cấp: <?= e($ncc) ?></h2>
                    <button type="button" class="btn red btn-sm btn-mo-huy" data-ma="<?= $maPhieuMoi ?>">Hủy lập phiếu</button>
                </div>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Mã phiếu</th>
                                <th>Sách</th>
                                <th>Tồn trước</th>
                                <th>Số lượng nhập</th>
                                <th>Tồn sau</th>
                                <th>Tổng tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><b>#<?= $maPhieuMoi ?></b></td>
                                <td><b><?= e($r['ten']) ?></b></td>
                                <td><?= (int)$r['truoc'] ?></td>
                                <td>+<?= (int)$r['sl'] ?></td>
                                <td class="tag-ok"><?= (int)$r['sau'] ?></td>
                                <td class="money"><?= tien($r['thanhTien']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="right"><b>Tổng tiền tất cả sách đã nhập</b></td>
                                <td class="money"><b><?= tien($tongTienPhieu) ?></b></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="row-actions"><a class="btn fill" href="kho-lap-phieu-nhap.php">Lập phiếu mới</a><a class="btn" href="kho-xem-ton-kho.php">Xem tồn kho</a></div>
            </section>
        <?php elseif ($buoc === 'xac_nhan_gia' && $canhBaoGia): ?>
            <div class="alert warning">
                <b>Cảnh báo chênh lệch giá nhập:</b> Đơn giá nhập của một số sách khác với giá đang lưu trong hệ thống. Vui lòng kiểm tra và xác nhận lại trước khi nhập kho.
            </div>
            <section class="card">
                <div class="head">
                    <h2>Xác nhận lại đơn giá nhập</h2>
                    <button type="button" class="btn red btn-sm btn-mo-huy">Hủy lập phiếu</button>
                </div>
                <p class="muted" style="margin:0 0 12px">
                    Nhà cung cấp: <b><?= e($ncc) ?></b> · Ngày nhập: <b><?= e(date('d/m/Y', strtotime($ngay))) ?></b>
                </p>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Sách</th>
                                <th>Số lượng nhập</th>
                                <th>Giá lưu trong CSDL</th>
                                <th>Đơn giá bạn nhập</th>
                                <th>Thành tiền nhập</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($canhBaoGia as $cb): ?>
                            <tr>
                                <td><b><?= e($cb['ten']) ?></b></td>
                                <td><?= (int)$cb['sl'] ?></td>
                                <td><?= tien($cb['giaDb']) ?></td>
                                <td class="tag-bad"><?= tien($cb['giaNhap']) ?></td>
                                <td class="money"><?= tien($cb['sl'] * $cb['giaNhap']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <form method="post" action="xu-ly-lap-phieu-nhap.php">
                    <?= csrfField() ?>
                    <input type="hidden" name="xacNhanGia" value="1">
                    <input type="hidden" name="ncc" value="<?= e($ncc) ?>">
                    <input type="hidden" name="ngay" value="<?= e($ngay) ?>">
                    <?php foreach ($dongForm as $df): ?>
                        <input type="hidden" name="sach[]" value="<?= e($df['ma']) ?>">
                        <input type="hidden" name="sl[]" value="<?= e($df['sl']) ?>">
                        <input type="hidden" name="dg[]" value="<?= e($df['dg']) ?>">
                    <?php endforeach; ?>
                    <div class="row-actions">
                        <button class="btn fill" type="submit" name="hanhDong" value="lap">Xác nhận nhập với giá này</button>
                        <button class="btn gray" type="submit" name="hanhDong" value="quay_lai">Quay lại chỉnh sửa</button>
                    </div>
                </form>
            </section>
        <?php else: ?>
            <?php if ($loi): ?>
                <div class="alert error">Không thể lưu phiếu nhập. Vui lòng điều chỉnh:
                    <ul><?php foreach ($loi as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <section class="card">
                <div class="head">
                    <h2>Thông tin phiếu nhập mới</h2>
                    <button type="button" class="btn red btn-sm btn-mo-huy">Hủy lập phiếu</button>
                </div>
                <form method="post" action="xu-ly-lap-phieu-nhap.php"><?= csrfField() ?>
                    <input type="hidden" name="hanhDong" value="lap">
                    <div class="form-grid">
                        <div class="field"><label>Nhà cung cấp <span class="req">*</span></label><input type="text" name="ncc" value="<?= e($ncc) ?>" placeholder="Ví dụ: NXB Trẻ"></div>
                        <div class="field"><label>Ngày nhập</label><input type="date" name="ngay" value="<?= e($ngay) ?>"></div>
                    </div>
                    <table class="table-input">
                        <thead><tr><th>Sách <span class="req">*</span></th><th style="width:160px">Số lượng nhập <span class="req">*</span></th><th style="width:180px">Đơn giá nhập (đ) <span class="req">*</span></th><th style="width:60px"></th></tr></thead>
                        <tbody id="thanBang">
                        <?php foreach ($dongForm as $df): ?>
                            <tr>
                                <td>
                                    <select name="sach[]">
                                        <option value="">— Chọn sách —</option>
                                        <?php foreach ($sachs as $s): ?><option value="<?= e($s['ma']) ?>" <?= (string)$df['ma'] === (string)$s['ma'] ? 'selected' : '' ?>><?= e($s['ten']) ?> (tồn: <?= (int)$s['ton'] ?>)</option><?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="number" name="sl[]" min="1" placeholder="0" value="<?= e($df['sl']) ?>" required></td>
                                <td><input type="number" name="dg[]" min="1" step="1" placeholder="Nhập đơn giá" value="<?= e($df['dg'] ?? '') ?>" required></td>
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
                            <td><input type="number" name="sl[]" min="1" placeholder="0" required></td>
                            <td><input type="number" name="dg[]" min="1" step="1" placeholder="Nhập đơn giá" required></td>
                            <td><button type="button" class="btn-xoa" title="Xóa dòng">✕</button></td>
                        </tr>
                    </template>
                    <button type="button" class="btn" id="themDong" style="margin-top:12px">+ Thêm dòng</button>
                    <div class="row-actions">
                        <button class="btn fill" type="submit">Xác nhận nhập</button>
                        <a class="btn gray" href="trang-chu.php">Hủy</a>
                    </div>
                </form>
            </section>
        <?php endif; ?>

        <?php if ($dsPhieuGanDay): ?>
            <section class="card">
                <details>
                    <summary style="cursor:pointer;font-weight:700;color:var(--primary-dark)">
                        Tra cứu mã phiếu nhập gần đây (<?= count($dsPhieuGanDay) ?>)
                    </summary>
                    <div style="overflow-x:auto;margin-top:12px">
                        <table>
                            <thead><tr><th>Mã phiếu</th><th>Ngày lập</th><th>Nhà cung cấp</th><th>Tổng SL</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($dsPhieuGanDay as $p):
                                $daHuy = strpos((string)$p['GhiChu'], '[DA HUY]') !== false;
                            ?>
                                <tr>
                                    <td><b>#<?= (int)$p['MaPhieu'] ?></b></td>
                                    <td><?= e(dinhDangNgay($p['NgayLap'])) ?></td>
                                    <td><?= e($p['NhaCungCap'] ?? '—') ?></td>
                                    <td><?= (int)$p['TongSL'] ?></td>
                                    <td class="money"><?= $p['TongTien'] !== null ? tien($p['TongTien']) : '—' ?></td>
                                    <td>
                                        <span class="badge <?= $daHuy ? 'danger' : 'ok' ?>"><?= $daHuy ? 'Đã hủy' : 'Hiệu lực' ?></span>
                                        <?php if ($daHuy && $p['GhiChu']): ?><span class="sub-meta"><?= e($p['GhiChu']) ?></span><?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!$daHuy): ?>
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
                    else { tr.querySelectorAll('select, input').forEach(function (el) { el.value = ''; }); }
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
