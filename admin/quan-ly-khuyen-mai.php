<?php
require_once("../both/auth_check.php");
requireRole(ROLE_ADMIN);  // chỉ quản trị viên mới vào được

// Mã chống giả mạo yêu cầu (CSRF) cho các nút Thêm / Sửa / Ngừng / Xóa
if (empty($_SESSION['csrf_km'])) {
    $_SESSION['csrf_km'] = bin2hex(random_bytes(32));
}

/* 1. HÀM HỖ TRỢ */
// Lấy một ô trong form POST (luôn là chuỗi, đã cắt khoảng trắng 2 đầu)
function kmPost($khoa)
{
    return is_string($_POST[$khoa] ?? null) ? trim($_POST[$khoa]) : '';
}
// "10.00" -> "10", "20000.00" -> "20000" (để điền vào ô nhập cho gọn)
function kmSo($v)
{
    return strpos((string) $v, '.') !== false ? rtrim(rtrim((string) $v, '0'), '.') : (string) $v;
}
// Giờ trong CSDL "2026-10-01 00:00:00" -> giá trị cho ô datetime-local "2026-10-01T00:00"
function kmChoO($s)
{
    return $s ? date('Y-m-d\TH:i', strtotime($s)) : '';
}
// Kiểm tra chuỗi có đúng dạng của ô datetime-local không?
function kmLaGio($s)
{
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $s);
    return $d && $d->format('Y-m-d\TH:i') === $s;
}
// Trạng thái THẬT của một khuyến mãi (tính theo giờ hiện tại, không chỉ nhìn cột TrangThai)
function kmTrangThai($k, $bayGio)
{
    if ($k['TrangThai'] === 'ngung') {
        return ['ngung', 'Đã ngừng', 'ngung'];
    }
    if ($k['TrangThai'] === 'het han' || $bayGio > strtotime($k['NgayKetThuc'])) {
        return ['ketthuc', 'Hết hạn', 'het'];
    }
    if ($bayGio < strtotime($k['NgayBatDau'])) {
        return ['sap', 'Sắp diễn ra', 'sap'];
    }
    if ((int) $k['DaDung'] >= (int) $k['SoLuong']) {
        return ['ketthuc', 'Hết lượt', 'het'];
    }
    return ['chay', 'Đang chạy', 'chay'];
}

$trang = strtok($_SERVER['REQUEST_URI'], '?');   // địa chỉ trang, bỏ phần ?sua=... phía sau
$loi   = [];                                     // lỗi nhập form (hiện ngay, không chuyển trang)
$form  = ['ma' => 0, 'code' => '', 'loai' => 'phan tram', 'gia_tri' => '', 'don_toi_thieu' => '0',
          'so_luong' => '', 'bat_dau' => '', 'ket_thuc' => '', 'danh_muc' => '0'];

/* 2. XỬ LÝ CÁC NÚT (gửi bằng POST) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanhDong = kmPost('hanh_dong');
    $ma       = (int) kmPost('ma');
    $quayVe   = $_SERVER['REQUEST_URI'];   // chuyển về đâu sau khi xử lý xong

    if (!hash_equals($_SESSION['csrf_km'], kmPost('csrf'))) {
        $_SESSION['km_tb'] = ['loi', 'Phiên làm việc đã hết hạn, vui lòng thử lại.'];
        header("Location: " . $quayVe);
        exit();
    }

    if ($hanhDong === 'them' || $hanhDong === 'sua') {
        // 2a. Thêm / sửa: giữ lại dữ liệu đã nhập để hiện lại nếu có lỗi
        $form = [
            'ma'            => $hanhDong === 'sua' ? $ma : 0,
            'code'          => strtoupper(kmPost('code')),
            'loai'          => kmPost('loai'),
            'gia_tri'       => kmPost('gia_tri'),
            'don_toi_thieu' => kmPost('don_toi_thieu'),
            'so_luong'      => kmPost('so_luong'),
            'bat_dau'       => kmPost('bat_dau'),
            'ket_thuc'      => kmPost('ket_thuc'),
            'danh_muc'      => (string) (int) kmPost('danh_muc'),
        ];

        $daDung = 0;
        if ($hanhDong === 'sua') {
            // Khi sửa: mã code giữ nguyên như cũ, và lấy số lượt đã dùng
            $stmt = $conn->prepare("SELECT k.MaCode,
                    (SELECT COUNT(*) FROM DonHang h WHERE h.MaKhuyenMai = k.MaKhuyenMai AND h.TrangThai <> 'da huy')
                 FROM KhuyenMai k WHERE k.MaKhuyenMai = ?");
            $stmt->bind_param("i", $ma);
            $stmt->execute();
            $cu = $stmt->get_result()->fetch_row();
            if (!$cu) {
                $loi[] = 'Khuyến mãi này không còn tồn tại.';
            } else {
                $form['code'] = $cu[0];
                $daDung       = (int) $cu[1];
            }
        } elseif (!preg_match('/^[A-Z0-9_-]{3,30}$/', $form['code'])) {
            $loi[] = 'Mã code 3-30 ký tự, chỉ gồm chữ không dấu, số, dấu gạch ngang hoặc gạch dưới.';
        }

        if (!in_array($form['loai'], ['phan tram', 'so tien co dinh'], true)) {
            $loi[] = 'Vui lòng chọn loại giảm giá.';
        }
        $giaTri = filter_var($form['gia_tri'], FILTER_VALIDATE_FLOAT);
        if ($giaTri === false || $giaTri <= 0) {
            $loi[] = 'Giá trị giảm phải lớn hơn 0.';
        } elseif ($form['loai'] === 'phan tram' && $giaTri > 100) {
            $loi[] = 'Giảm theo phần trăm thì tối đa 100%.';
        } elseif ($giaTri > 1000000000) {
            $loi[] = 'Giá trị giảm quá lớn.';
        }
        $donToiThieu = filter_var($form['don_toi_thieu'], FILTER_VALIDATE_FLOAT);
        if ($donToiThieu === false || $donToiThieu < 0 || $donToiThieu > 1000000000) {
            $loi[] = 'Đơn tối thiểu phải từ 0 trở lên.';
        }
        $soLuong = filter_var($form['so_luong'], FILTER_VALIDATE_INT);
        if ($soLuong === false || $soLuong < 1 || $soLuong > 1000000) {
            $loi[] = 'Số lượt dùng phải từ 1 đến 1.000.000.';
        } elseif ($soLuong < $daDung) {
            $loi[] = "Mã này đã được dùng $daDung lần, số lượt không thể ít hơn.";
        }
        if (!kmLaGio($form['bat_dau']) || !kmLaGio($form['ket_thuc'])) {
            $loi[] = 'Vui lòng chọn đủ ngày giờ bắt đầu và kết thúc.';
        } elseif ($form['ket_thuc'] <= $form['bat_dau']) {
            $loi[] = 'Thời điểm kết thúc phải sau thời điểm bắt đầu.';
        }
        $maDanhMuc = (int) $form['danh_muc'];
        if ($maDanhMuc > 0) {
            $stmt = $conn->prepare("SELECT 1 FROM DanhMuc WHERE MaDanhMuc = ?");
            $stmt->bind_param("i", $maDanhMuc);
            $stmt->execute();
            if ($stmt->get_result()->num_rows === 0) {
                $loi[] = 'Danh mục đã chọn không tồn tại.';
            }
        }
        if ($hanhDong === 'them' && preg_match('/^[A-Z0-9_-]{3,30}$/', $form['code'])) {   // báo trùng mã ngay cả khi ô khác còn lỗi
            $stmt = $conn->prepare("SELECT 1 FROM KhuyenMai WHERE MaCode = ? LIMIT 1");
            $stmt->bind_param("s", $form['code']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $loi[] = 'Mã code này đã tồn tại.';
            }
        }

        if (!$loi) {
            $batDau  = str_replace('T', ' ', $form['bat_dau']) . ':00';
            $ketThuc = str_replace('T', ' ', $form['ket_thuc']) . ':00';
            $dm      = $maDanhMuc > 0 ? $maDanhMuc : null;   // null = áp dụng toàn sàn
            try {
                if ($hanhDong === 'them') {
                    $stmt = $conn->prepare("INSERT INTO KhuyenMai (MaCode, LoaiGiam, GiaTriGiam, DonToiThieu, SoLuong, NgayBatDau, NgayKetThuc, MaDanhMuc)
                                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssddissi", $form['code'], $form['loai'], $giaTri, $donToiThieu, $soLuong, $batDau, $ketThuc, $dm);
                    $stmt->execute();
                    $_SESSION['km_tb'] = ['ok', 'Đã thêm khuyến mãi ' . $form['code'] . '.'];
                } else {
                    $stmt = $conn->prepare("UPDATE KhuyenMai SET LoaiGiam = ?, GiaTriGiam = ?, DonToiThieu = ?, SoLuong = ?,
                                            NgayBatDau = ?, NgayKetThuc = ?, MaDanhMuc = ? WHERE MaKhuyenMai = ?");
                    $stmt->bind_param("sddissii", $form['loai'], $giaTri, $donToiThieu, $soLuong, $batDau, $ketThuc, $dm, $ma);
                    $stmt->execute();
                    $_SESSION['km_tb'] = ['ok', 'Đã lưu khuyến mãi ' . $form['code'] . '.'];
                }
                header("Location: " . $trang);   // về trang sạch (đóng form sửa)
                exit();
            } catch (mysqli_sql_exception $ex) {
                $loi[] = $ex->getCode() === 1062 ? 'Mã code này đã tồn tại.' : 'Có lỗi hệ thống, vui lòng thử lại sau.';
            }
        }
        // Có lỗi: KHÔNG chuyển trang, để hiện lại form với dữ liệu vừa nhập

    } elseif ($hanhDong === 'ngung') {
        $stmt = $conn->prepare("UPDATE KhuyenMai SET TrangThai = 'ngung' WHERE MaKhuyenMai = ? AND TrangThai <> 'ngung'");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        $_SESSION['km_tb'] = $stmt->affected_rows === 1
            ? ['ok', 'Đã ngừng khuyến mãi. Khách không dùng được mã này nữa.']
            : ['loi', 'Không tìm thấy khuyến mãi hoặc đã ngừng rồi.'];
        header("Location: " . $quayVe);
        exit();

    } elseif ($hanhDong === 'kich_hoat') {
        $stmt = $conn->prepare("UPDATE KhuyenMai SET TrangThai = 'con hieu luc' WHERE MaKhuyenMai = ? AND TrangThai = 'ngung'");
        $stmt->bind_param("i", $ma);
        $stmt->execute();
        $_SESSION['km_tb'] = $stmt->affected_rows === 1
            ? ['ok', 'Đã kích hoạt lại khuyến mãi.']
            : ['loi', 'Không tìm thấy khuyến mãi hoặc không ở trạng thái ngừng.'];
        header("Location: " . $quayVe);
        exit();

    } elseif ($hanhDong === 'xoa') {
        // Chỉ xóa khi CHƯA có đơn hàng nào dùng mã (xóa mã đã dùng sẽ làm mất lịch sử đơn hàng)
        $stmt = $conn->prepare("DELETE FROM KhuyenMai WHERE MaKhuyenMai = ?
                                AND NOT EXISTS (SELECT 1 FROM DonHang WHERE MaKhuyenMai = ?)");
        $stmt->bind_param("ii", $ma, $ma);
        $stmt->execute();
        $_SESSION['km_tb'] = $stmt->affected_rows === 1
            ? ['ok', 'Đã xóa khuyến mãi.']
            : ['loi', 'Không thể xóa: mã đã được dùng trong đơn hàng. Hãy dùng nút Ngừng.'];
        header("Location: " . $quayVe);
        exit();
    }
}
// Thông báo kết quả của lần thao tác trước (chỉ hiện một lần).
$tb = $_SESSION['km_tb'] ?? null;
unset($_SESSION['km_tb']);

/* 3. LẤY DANH SÁCH KHUYẾN MÃI + TÍNH TRẠNG THÁI THẬT */
$bayGio = time();
$rs = $conn->query(
    "SELECT k.MaKhuyenMai, k.MaCode, k.LoaiGiam, k.GiaTriGiam, k.DonToiThieu, k.SoLuong,
            k.NgayBatDau, k.NgayKetThuc, k.TrangThai, k.MaDanhMuc, d.TenDanhMuc,
            (SELECT COUNT(*) FROM DonHang h WHERE h.MaKhuyenMai = k.MaKhuyenMai AND h.TrangThai <> 'da huy') AS DaDung,
            (SELECT COUNT(*) FROM DonHang h2 WHERE h2.MaKhuyenMai = k.MaKhuyenMai) AS SoDon
       FROM KhuyenMai k
       LEFT JOIN DanhMuc d ON d.MaDanhMuc = k.MaDanhMuc
      ORDER BY k.NgayBatDau DESC, k.MaKhuyenMai DESC");
$tatCa = $rs->fetch_all(MYSQLI_ASSOC);

$cacTab = ['tat_ca' => 'Tất cả', 'chay' => 'Đang chạy', 'sap' => 'Sắp diễn ra', 'ketthuc' => 'Đã kết thúc', 'ngung' => 'Đã ngừng'];
$demTab = array_fill_keys(array_keys($cacTab), 0);
foreach ($tatCa as $i => $k) {
    $tatCa[$i]['tt'] = kmTrangThai($k, $bayGio);   // [nhóm tab, chữ hiện, kiểu màu]
    $demTab['tat_ca']++;
    $demTab[$tatCa[$i]['tt'][0]]++;
}

/* 4. BỘ LỌC: tab + tìm theo mã code */
$tab = in_array($_GET['tab'] ?? '', array_keys($cacTab), true) ? $_GET['tab'] : 'tat_ca';
$q   = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$dsKM = array_values(array_filter($tatCa, function ($k) use ($tab, $q) {
    return ($tab === 'tat_ca' || $k['tt'][0] === $tab)
        && ($q === '' || mb_stripos($k['MaCode'], $q) !== false);
}));

/* 5. CHẾ ĐỘ SỬA: bấm "Sửa" thì trang mở lại với ?sua=mã và điền sẵn vào form */
$maSua = $_SERVER['REQUEST_METHOD'] === 'POST' ? $form['ma'] : (int) ($_GET['sua'] ?? 0);
$dangSua = null;
if ($maSua > 0) {
    foreach ($tatCa as $k) {
        if ((int) $k['MaKhuyenMai'] === $maSua) {
            $dangSua = $k;
        }
    }
    if ($dangSua && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $form = [
            'ma'            => (int) $dangSua['MaKhuyenMai'],
            'code'          => $dangSua['MaCode'],
            'loai'          => $dangSua['LoaiGiam'],
            'gia_tri'       => kmSo($dangSua['GiaTriGiam']),
            'don_toi_thieu' => kmSo($dangSua['DonToiThieu']),
            'so_luong'      => (string) $dangSua['SoLuong'],
            'bat_dau'       => kmChoO($dangSua['NgayBatDau']),
            'ket_thuc'      => kmChoO($dangSua['NgayKetThuc']),
            'danh_muc'      => (string) (int) $dangSua['MaDanhMuc'],
        ];
    }
}
// Danh sách danh mục cho ô chọn "Áp dụng cho"
$dsDanhMuc = $conn->query("SELECT MaDanhMuc, TenDanhMuc FROM DanhMuc ORDER BY TenDanhMuc ASC")->fetch_all(MYSQLI_ASSOC);

include("../layout/header.php");
?>

<link rel="stylesheet" href="<?= BASE_URL ?>css/quan-ly-khuyen-mai.css">

<div class="layout admin-page">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <div>
            <h1 class="km-title">Quản lý khuyến mãi</h1>
            <p class="km-sub">Tạo và quản lý các mã giảm giá cho khách hàng</p>
        </div>

        <?php if ($tb): ?>
            <div class="km-tb km-tb-<?= e($tb[0]) ?>" role="status"><?= e($tb[1]) ?></div>
        <?php endif; ?>

        <!-- Form thêm / sửa khuyến mãi -->
        <section class="km-panel" id="form-km">
            <h2 class="km-h2"><?= $dangSua ? 'Sửa khuyến mãi ' . e($dangSua['MaCode']) : 'Thêm khuyến mãi mới' ?></h2>

            <?php if ($loi): ?>
                <ul class="km-loi" role="alert">
                    <?php foreach ($loi as $m): ?><li><?= e($m) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" action="<?= e($trang . ($dangSua ? '?sua=' . (int) $dangSua['MaKhuyenMai'] : '')) ?>" class="km-form">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_km']) ?>">
                <input type="hidden" name="hanh_dong" value="<?= $dangSua ? 'sua' : 'them' ?>">
                <input type="hidden" name="ma" value="<?= $dangSua ? (int) $dangSua['MaKhuyenMai'] : 0 ?>">

                <label>Mã code *
                    <input type="text" name="code" value="<?= e($form['code']) ?>" maxlength="30" required
                           placeholder="Ví dụ: GIAM10" <?= $dangSua ? 'readonly' : '' ?>>
                </label>
                <label>Loại giảm *
                    <select name="loai">
                        <option value="phan tram"<?= $form['loai'] === 'phan tram' ? ' selected' : '' ?>>Giảm theo %</option>
                        <option value="so tien co dinh"<?= $form['loai'] === 'so tien co dinh' ? ' selected' : '' ?>>Giảm số tiền cố định (đ)</option>
                    </select>
                </label>
                <label>Giá trị giảm *
                    <input type="number" name="gia_tri" value="<?= e($form['gia_tri']) ?>" min="0" step="any" required placeholder="10 (%) hoặc 20000 (đ)">
                </label>
                <label>Đơn tối thiểu (đ)
                    <input type="number" name="don_toi_thieu" value="<?= e($form['don_toi_thieu']) ?>" min="0" step="any" required>
                </label>
                <label>Số lượt dùng *
                    <input type="number" name="so_luong" value="<?= e($form['so_luong']) ?>" min="1" max="1000000" step="1" required>
                </label>
                <label>Áp dụng cho
                    <select name="danh_muc">
                        <option value="0">Tất cả danh mục (toàn sàn)</option>
                        <?php foreach ($dsDanhMuc as $dm): ?>
                            <option value="<?= (int) $dm['MaDanhMuc'] ?>"<?= (string) $dm['MaDanhMuc'] === $form['danh_muc'] ? ' selected' : '' ?>><?= e($dm['TenDanhMuc']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Bắt đầu *
                    <input type="datetime-local" name="bat_dau" value="<?= e($form['bat_dau']) ?>" required>
                </label>
                <label>Kết thúc *
                    <input type="datetime-local" name="ket_thuc" value="<?= e($form['ket_thuc']) ?>" required>
                </label>

                <div class="km-nut">
                    <button type="submit" class="km-btn"><?= $dangSua ? 'Lưu thay đổi' : '+ Thêm khuyến mãi' ?></button>
                    <?php if ($dangSua): ?>
                        <a class="km-huy" href="<?= e($trang) ?>">Hủy</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- Tab lọc theo trạng thái -->
        <nav class="km-tabs" aria-label="Lọc theo trạng thái">
            <?php foreach ($cacTab as $khoa => $ten): ?>
                <a class="km-tab<?= $khoa === $tab ? ' active' : '' ?>"
                   href="?tab=<?= urlencode($khoa) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>">
                    <?= e($ten) ?> <span class="km-so"><?= $demTab[$khoa] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Tìm theo mã code (giữ nguyên tab đang chọn) -->
        <form class="km-loc" method="get">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm theo mã code..." aria-label="Tìm khuyến mãi">
            <button type="submit" class="km-btn">Tìm</button>
            <?php if ($q !== ''): ?>
                <a class="km-xoa-loc" href="?tab=<?= urlencode($tab) ?>">Xóa tìm kiếm</a>
            <?php endif; ?>
        </form>

        <!-- Bảng khuyến mãi -->
        <section class="km-panel">
            <p class="km-dem">Có <b><?= count($dsKM) ?></b> khuyến mãi trong mục "<?= e($cacTab[$tab]) ?>"</p>

            <?php if (!$dsKM): ?>
                <p class="km-empty">Không có khuyến mãi nào.</p>
            <?php else: ?>
                <div class="km-cuon">
                    <table class="km-table">
                        <thead>
                            <tr>
                                <th scope="col">Mã code</th>
                                <th scope="col">Mức giảm</th>
                                <th scope="col" class="r">Đơn tối thiểu</th>
                                <th scope="col">Áp dụng cho</th>
                                <th scope="col">Thời gian</th>
                                <th scope="col" class="r">Đã dùng</th>
                                <th scope="col">Trạng thái</th>
                                <th scope="col" class="r">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dsKM as $k): ?>
                                <tr>
                                    <td><b class="km-code"><?= e($k['MaCode']) ?></b></td>
                                    <td>
                                        <?php if ($k['LoaiGiam'] === 'phan tram'): ?>
                                            Giảm <?= e(kmSo($k['GiaTriGiam'])) ?>%
                                        <?php else: ?>
                                            Giảm <?= e(dinhDangTien($k['GiaTriGiam'])) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="r"><?= (float) $k['DonToiThieu'] > 0 ? e(dinhDangTien($k['DonToiThieu'])) : '—' ?></td>
                                    <td><?= e($k['TenDanhMuc'] ?: 'Toàn sàn') ?></td>
                                    <td class="km-gio">
                                        <?= e(date('d/m/Y H:i', strtotime($k['NgayBatDau']))) ?><br>
                                        → <?= e(date('d/m/Y H:i', strtotime($k['NgayKetThuc']))) ?>
                                    </td>
                                    <td class="r"><?= (int) $k['DaDung'] ?> / <?= (int) $k['SoLuong'] ?></td>
                                    <td><span class="km-nhan <?= e($k['tt'][2]) ?>"><?= e($k['tt'][1]) ?></span></td>
                                    <td class="r">
                                        <div class="km-hanhdong">
                                            <a class="km-btn-nho" href="?sua=<?= (int) $k['MaKhuyenMai'] ?>#form-km">Sửa</a>

                                            <form method="post" class="km-inline">
                                                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_km']) ?>">
                                                <input type="hidden" name="hanh_dong" value="<?= $k['TrangThai'] === 'ngung' ? 'kich_hoat' : 'ngung' ?>">
                                                <input type="hidden" name="ma" value="<?= (int) $k['MaKhuyenMai'] ?>">
                                                <button type="submit" class="km-btn-nho"><?= $k['TrangThai'] === 'ngung' ? 'Kích hoạt' : 'Ngừng' ?></button>
                                            </form>

                                            <!-- Xóa: chỉ hiện khi chưa có đơn hàng nào dùng mã -->
                                            <?php if ((int) $k['SoDon'] === 0): ?>
                                                <form method="post" class="km-inline" onsubmit="return confirm('Xóa vĩnh viễn khuyến mãi này?');">
                                                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_km']) ?>">
                                                    <input type="hidden" name="hanh_dong" value="xoa">
                                                    <input type="hidden" name="ma" value="<?= (int) $k['MaKhuyenMai'] ?>">
                                                    <button type="submit" class="km-btn-nho km-do">Xóa</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>

<?php include("../layout/footer.php"); ?>