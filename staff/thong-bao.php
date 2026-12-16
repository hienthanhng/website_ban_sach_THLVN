<?php
require_once __DIR__ . '/inc/du-lieu.php';
$tieuDe = 'Thông báo nhân viên';
$moTa   = 'Tổng hợp các đơn hàng mới, tin nhắn hỗ trợ, yêu cầu đổi trả, cảnh báo tồn kho và kết quả duyệt sách.';

$tabHopLe = ['tat_ca', 'don_hang', 'ho_tro', 'doi_tra', 'ton_kho', 'duyet_sach'];
$tabReq   = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'tat_ca';
$tab      = in_array($tabReq, $tabHopLe, true) ? $tabReq : 'tat_ca';

$dsThongBao = [];

// 1. Đơn hàng chờ xác nhận
foreach ($donHangs as $d) {
    if ($d['trangThai'] !== 'cho') { continue; }
    $dsThongBao[] = [
        'nhom'   => 'don_hang',
        'nhan'   => 'Đơn chờ xác nhận',
        'lop'    => 'warn',
        'tieuDe' => 'Đơn hàng mới #' . $d['ma'] . ' từ ' . $d['khach'],
        'moTa'   => 'Tổng tiền hàng: ' . tien(tongDon($d, $sachs)) . ' · Giao tới: ' . $d['diaChi'],
        'thoiGian' => $d['ngay'],
        'href'   => 'donhang-xac-nhan.php?ma=' . urlencode($d['ma']),
        'nut'    => 'Xem & xác nhận →',
    ];
}

// 2. Tin nhắn hỗ trợ & tư vấn chưa phản hồi
foreach ($hoTros as $h) {
    $dsThongBao[] = [
        'nhom'   => 'ho_tro',
        'nhan'   => 'Hỗ trợ khách hàng',
        'lop'    => 'ok',
        'tieuDe' => 'Tin nhắn mới từ ' . $h['khach'],
        'moTa'   => $h['noiDung'],
        'thoiGian' => $h['ngay'],
        'href'   => 'khachhang-ho-tro-tu-van.php?kh=' . urlencode($h['maKhach'] ?? ''),
        'nut'    => 'Mở khung chat →',
    ];
}

// 3. Yêu cầu đổi/trả chờ duyệt
foreach ($doiTras as $dt) {
    $dsThongBao[] = [
        'nhom'   => 'doi_tra',
        'nhan'   => $dt['loai'],
        'lop'    => 'danger',
        'tieuDe' => $dt['loai'] . ' đơn #' . $dt['donHang'] . ' – ' . $dt['khach'],
        'moTa'   => 'Sách: ' . $dt['sach'] . ' (×' . (int)$dt['sl'] . ') · Lý do: ' . $dt['lyDo'],
        'thoiGian' => $dt['ngay'],
        'href'   => 'khachhang-xu-ly-doi-tra.php?ma=' . urlencode($dt['ma']),
        'nut'    => 'Xử lý đổi/trả →',
    ];
}

// 4. Cảnh báo tồn kho
foreach ($sachs as $s) {
    if ($s['trangThai'] === 'an' || $s['ton'] > $NGUONG) { continue; }
    $ttKho = trangThaiKho($s['ton'], $NGUONG);
    $dsThongBao[] = [
        'nhom'   => 'ton_kho',
        'nhan'   => $ttKho[1],
        'lop'    => $ttKho[0],
        'tieuDe' => 'Cảnh báo tồn kho: ' . $s['ten'],
        'moTa'   => 'Hiện chỉ còn ' . (int)$s['ton'] . ' cuốn trong kho.',
        'thoiGian' => 'Kho hàng',
        'href'   => 'kho-lap-phieu-nhap.php',
        'nut'    => 'Lập phiếu nhập →',
    ];
}

// 5. Kết quả duyệt sách từ quản trị viên
$sachDuyet = truyVan(
    $conn,
    "SELECT MaSach, TenSach, TrangThaiDuyet, LyDoTuChoi, NgayTao
       FROM Sach
      WHERE TrangThaiDuyet IN ('da duyet', 'bi tu choi')
      ORDER BY NgayTao DESC, MaSach DESC
      LIMIT 15"
);
foreach ($sachDuyet as $sd) {
    $duocDuyet = $sd['TrangThaiDuyet'] === 'da duyet';
    $dsThongBao[] = [
        'nhom'   => 'duyet_sach',
        'nhan'   => $duocDuyet ? 'Đã duyệt sách' : 'Sách bị từ chối',
        'lop'    => $duocDuyet ? 'ok' : 'danger',
        'tieuDe' => $sd['TenSach'] . ' (#' . (int)$sd['MaSach'] . ')',
        'moTa'   => $duocDuyet ? 'Quản trị viên đã duyệt cho phép hiển thị bán.' : ('Lý do từ chối: ' . ($sd['LyDoTuChoi'] ?: 'Không ghi rõ')),
        'thoiGian' => dinhDangNgay($sd['NgayTao']),
        'href'   => 'sach-sua.php?ma=' . (int)$sd['MaSach'],
        'nut'    => $duocDuyet ? 'Xem thông tin →' : 'Sửa thông tin sách →',
    ];
}

$dem = array_fill_keys($tabHopLe, 0);
$dem['tat_ca'] = count($dsThongBao);
foreach ($dsThongBao as $tb) {
    if (isset($dem[$tb['nhom']])) {
        $dem[$tb['nhom']]++;
    }
}

$dsHienThi = $tab === 'tat_ca'
    ? $dsThongBao
    : array_values(array_filter($dsThongBao, fn($tb) => $tb['nhom'] === $tab));

$tabs = [
    ['tat_ca',     'Tất cả',            $dem['tat_ca']],
    ['don_hang',   'Đơn chờ xác nhận',  $dem['don_hang']],
    ['ho_tro',     'Hỗ trợ khách hàng', $dem['ho_tro']],
    ['doi_tra',    'Đổi / trả hàng',    $dem['doi_tra']],
    ['ton_kho',    'Cảnh báo tồn kho',  $dem['ton_kho']],
    ['duyet_sach', 'Kết quả duyệt sách',$dem['duyet_sach']],
];

require __DIR__ . '/inc/dau.php';
?>
        <section class="card">
            <div class="pills" style="margin-top:0">
                <?php foreach ($tabs as [$k, $lbl, $so]): ?>
                    <a class="pill <?= $tab === $k ? 'fill' : '' ?>" href="?tab=<?= e($k) ?>">
                        <?= e($lbl) ?> (<?= (int)$so ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if (!$dsHienThi): ?>
            <section class="card">
                <div class="alert info">Hiện không có thông báo nào trong mục này.</div>
            </section>
        <?php else: ?>
            <section class="card">
                <ul class="list">
                    <?php foreach ($dsHienThi as $tb): ?>
                        <li style="align-items:flex-start">
                            <div style="min-width:0;flex:1">
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
                                    <span class="badge <?= e($tb['lop']) ?>"><?= e($tb['nhan']) ?></span>
                                    <small><?= e($tb['thoiGian']) ?></small>
                                </div>
                                <b><?= e($tb['tieuDe']) ?></b>
                                <small style="display:block;margin-top:3px;line-height:1.45"><?= e($tb['moTa']) ?></small>
                            </div>
                            <a class="btn" href="<?= e($tb['href']) ?>" style="padding:7px 14px;font-size:13px;white-space:nowrap"><?= e($tb['nut']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
<?php require __DIR__ . '/inc/cuoi.php'; ?>
