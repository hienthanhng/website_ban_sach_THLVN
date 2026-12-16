<?php
/** Header chung cho cả 3 vai trò (Khách hàng / Khách vãng lai, Nhân viên, Quản trị viên).
 *  Mỗi trang nạp file này ở ĐẦU trang, và nạp layout/footer.php ở CUỐI trang. */
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";

if (!defined('APP_NAME'))    define('APP_NAME', 'NHÓM 4');
if (!defined('APP_TAGLINE')) define('APP_TAGLINE', 'Nhà sách trực tuyến');

// Kiểm tra tài khoản đang giữ session có bị khóa giữa phiên không
if (!empty($_SESSION['user_id'])) {
    kiemTraTaiKhoanHoatDong($conn);
}

$daDangNhap = !empty($_SESSION['user_id']);
$role       = $_SESSION['role'] ?? '';
$tenUser    = $_SESSION['fullname'] ?? ($_SESSION['username'] ?? '');
$laKhach    = $daDangNhap && $role === ROLE_CUSTOMER;
$laNhanVien = $daDangNhap && $role === ROLE_STAFF;
$laAdmin    = $daDangNhap && $role === ROLE_ADMIN;
$cartCount  = $laKhach ? array_sum((array) ($_SESSION['cart'] ?? [])) : 0;

$nhanVaiTro = [
    ROLE_ADMIN    => 'Quản trị viên',
    ROLE_STAFF    => 'Nhân viên',
    ROLE_CUSTOMER => 'Khách hàng',
][$role] ?? 'Thành viên';

$chuCai = chuCaiDau($tenUser);
if ($chuCai === 'NV' && $laAdmin) {
    $chuCai = 'AD';
} elseif ($chuCai === 'NV' && $laKhach) {
    $chuCai = 'KH';
}

// Link trang chủ theo vai trò
$homeUrl = BASE_URL . 'index.php';
if ($laAdmin) {
    $homeUrl = BASE_URL . 'admin/thong-ke.php';
} elseif ($laNhanVien) {
    $homeUrl = BASE_URL . 'staff/trang-chu.php';
}

// Chuông thông báo & số lượng badge theo vai trò
$bellUrl   = BASE_URL . 'customer/thong-bao.php';
$bellTitle = 'Thông báo';
$bellCount = 0;
$staffBellItems = [];

if ($laNhanVien) {
    $bellUrl   = BASE_URL . 'staff/thong-bao.php';
    $bellTitle = 'Thông báo & việc cần xử lý';
    if (isset($soViecCanXuLy)) {
        $bellCount = (int) $soViecCanXuLy;
    } else {
        $rNV = $conn->query(
            "SELECT
                (SELECT COUNT(*) FROM DonHang WHERE TrangThai = 'cho xac nhan')
              + (SELECT COUNT(*) FROM Sach WHERE TrangThai <> 'an' AND SoLuongTon <= 5)
              + (SELECT COUNT(*) FROM YeuCauDoiTra WHERE TrangThai = 'cho duyet')
              + (SELECT COUNT(*) FROM YeuCauHoTro WHERE TrangThai IN ('moi', 'dang xu ly')) AS Tong"
        );
        $bellCount = $rNV ? (int) ($rNV->fetch_row()[0] ?? 0) : 0;
    }

    // Lấy tối đa 8 thông báo việc cần xử lý mới nhất cho menu chuông nhân viên
    $rsDH = $conn->query("SELECT d.MaDonHang, k.HoTen FROM DonHang d JOIN KhachHang k ON k.MaKhachHang = d.MaKhachHang WHERE d.TrangThai = 'cho xac nhan' ORDER BY d.NgayDat DESC LIMIT 3");
    if ($rsDH) {
        while ($r = $rsDH->fetch_assoc()) {
            $staffBellItems[] = [
                'title' => 'Đơn chờ xác nhận #' . (int)$r['MaDonHang'],
                'sub'   => 'Khách hàng: ' . $r['HoTen'],
                'href'  => BASE_URL . 'staff/donhang-xac-nhan.php?ma=' . (int)$r['MaDonHang'],
            ];
        }
    }
    $rsHT = $conn->query(
        "SELECT y.MaKhachHang, k.HoTen, COUNT(*) AS SoTin,
                SUBSTRING_INDEX(GROUP_CONCAT(y.NoiDung ORDER BY y.NgayTao DESC SEPARATOR ' || '), ' || ', 1) AS TinMoi
           FROM YeuCauHoTro y
           JOIN KhachHang k ON k.MaKhachHang = y.MaKhachHang
          WHERE y.TrangThai IN ('moi', 'dang xu ly')
          GROUP BY y.MaKhachHang, k.HoTen
          ORDER BY MAX(y.NgayTao) DESC
          LIMIT 3"
    );
    if ($rsHT) {
        while ($r = $rsHT->fetch_assoc()) {
            $soTin = (int)$r['SoTin'];
            $staffBellItems[] = [
                'title' => 'Tin nhắn hỗ trợ từ ' . $r['HoTen'] . ($soTin > 1 ? " ($soTin tin)" : ''),
                'sub'   => mb_strimwidth((string)$r['TinMoi'], 0, 55, '...'),
                'href'  => BASE_URL . 'staff/khachhang-ho-tro-tu-van.php?kh=' . (int)$r['MaKhachHang'],
            ];
        }
    }
    $rsDT = $conn->query("SELECT y.MaYeuCauDoiTra, y.MaDonHang, y.LoaiYeuCau FROM YeuCauDoiTra y WHERE y.TrangThai = 'cho duyet' ORDER BY y.NgayTao DESC LIMIT 2");
    if ($rsDT) {
        while ($r = $rsDT->fetch_assoc()) {
            $loai = $r['LoaiYeuCau'] === 'doi hang' ? 'Đổi hàng' : 'Trả hàng';
            $staffBellItems[] = [
                'title' => $loai . ' đơn #' . (int)$r['MaDonHang'],
                'sub'   => 'Yêu cầu #' . (int)$r['MaYeuCauDoiTra'] . ' đang chờ duyệt',
                'href'  => BASE_URL . 'staff/khachhang-xu-ly-doi-tra.php?ma=' . (int)$r['MaYeuCauDoiTra'],
            ];
        }
    }
    $rsKho = $conn->query("SELECT COUNT(*) FROM Sach WHERE TrangThai <> 'an' AND SoLuongTon <= 5");
    $soSapHet = $rsKho ? (int)($rsKho->fetch_row()[0] ?? 0) : 0;
    if ($soSapHet > 0) {
        $staffBellItems[] = [
            'title' => $soSapHet . ' đầu sách sắp hết / hết hàng',
            'sub'   => 'Kiểm tra tồn kho và lập phiếu nhập',
            'href'  => BASE_URL . 'staff/kho-xem-ton-kho.php',
        ];
    }
} elseif ($laAdmin) {
    $bellUrl   = BASE_URL . 'admin/duyet-sach.php?tab=cho+duyet';
    $bellTitle = 'Sách chờ duyệt';
    $rAD = $conn->query("SELECT COUNT(*) FROM Sach WHERE TrangThaiDuyet = 'cho duyet'");
    $bellCount = $rAD ? (int) ($rAD->fetch_row()[0] ?? 0) : 0;
} else {
    require_once __DIR__ . "/../controllers/CtrlThongBao.php";
    $ctrlThongBaoHeader = new CtrlThongBao($conn);
    $bellCount = $ctrlThongBaoHeader->demChuaDoc($laKhach ? (int) $_SESSION['user_id'] : null);
}

$pageTitle = isset($tieuDe) && $tieuDe !== '' ? $tieuDe . ' - ' . APP_NAME : APP_NAME;
$extraCss  = isset($extraCss) && is_array($extraCss) ? $extraCss : [];
$loaiTim   = is_string($_GET['loai'] ?? null) ? $_GET['loai'] : 'tat_ca';
$qTim      = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lora:wght@400;600;700&display=swap">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/style.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/style.css') ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>css/breadcrumb.css?v=<?= (int) @filemtime(__DIR__ . '/../css/breadcrumb.css') ?>">
  <?php foreach ($extraCss as $cssPath):
      $absCss = __DIR__ . '/../' . $cssPath;
  ?>
    <link rel="stylesheet" href="<?= BASE_URL . e($cssPath) ?>?v=<?= (int) @filemtime($absCss) ?>">
  <?php endforeach; ?>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= e($homeUrl) ?>">
    <?= e(APP_NAME) ?>
    <small><?= e(APP_TAGLINE) ?></small>
  </a>

  <?php if ($laNhanVien): ?>
  <form class="search" role="search" action="<?= BASE_URL ?>staff/sach-tim.php" method="get">
    <select name="loai" aria-label="Phạm vi tìm kiếm nội bộ">
      <?php foreach (['tat_ca' => 'Tất cả', 'sach' => 'Sách', 'don_hang' => 'Đơn hàng', 'khach_hang' => 'Khách hàng'] as $k => $lbl): ?>
        <option value="<?= e($k) ?>"<?= $loaiTim === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($qTim) ?>"
           placeholder="Tìm kiếm nội bộ: sách, mã đơn, khách hàng..." aria-label="Tìm kiếm nội bộ">
    <button type="submit">Tìm</button>
  </form>
  <?php elseif ($laAdmin): ?>
  <form class="search" role="search" action="<?= BASE_URL ?>admin/tim-kiem.php" method="get">
    <select name="loai" aria-label="Phạm vi tìm kiếm nội bộ">
      <?php foreach (['tat_ca' => 'Tất cả', 'sach' => 'Sách', 'tai_khoan' => 'Tài khoản', 'don_hang' => 'Đơn hàng', 'khuyen_mai' => 'Khuyến mãi'] as $k => $lbl): ?>
        <option value="<?= e($k) ?>"<?= $loaiTim === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($qTim) ?>"
           placeholder="Tìm kiếm nội bộ: sách, tài khoản, đơn hàng, mã giảm giá..." aria-label="Tìm kiếm nội bộ">
    <button type="submit">Tìm</button>
  </form>
  <?php else: ?>
  <form class="search" role="search" action="<?= BASE_URL ?>customer/tim-kiem.php" method="get">
    <select name="the_loai" aria-label="Thể loại" onchange="this.form.submit()">
      <option value="">Tất cả</option>
      <?php
      $sqlDanhMuc = "SELECT MaDanhMuc, TenDanhMuc
                     FROM DanhMuc
                     WHERE TrangThai = 'hien thi'
                     ORDER BY TenDanhMuc ASC";
      $resultDanhMuc = $conn->query($sqlDanhMuc);
      if ($resultDanhMuc):
          while ($dm = $resultDanhMuc->fetch_assoc()):
      ?>
          <option value="<?= (int)$dm['MaDanhMuc'] ?>"
              <?= (string)($_GET['the_loai'] ?? '') === (string)$dm['MaDanhMuc'] ? 'selected' : '' ?>>
              <?= e($dm['TenDanhMuc']) ?>
          </option>
      <?php
          endwhile;
      endif;
      ?>
    </select>
    <input type="search" name="q"
           value="<?= e($qTim) ?>"
           placeholder="Tìm tên sách, tác giả, ISBN..." aria-label="Tìm kiếm">
    <button type="submit">Tìm</button>
  </form>
  <?php endif; ?>

  <?php if ($daDangNhap): ?>
    <div class="actions">
      <?php if ($laNhanVien): ?>
        <div class="notif-wrap">
          <button type="button" class="icon-btn" id="staffBellBtn"
                  aria-label="<?= e($bellTitle) ?>" aria-expanded="false" aria-controls="staffNotifMenu"
                  title="<?= e($bellTitle) ?>">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>
            </svg>
            <?php if ($bellCount > 0): ?><span class="badge"><?= $bellCount > 99 ? '99+' : (int) $bellCount ?></span><?php endif; ?>
          </button>
          <div class="notif-menu" id="staffNotifMenu" hidden>
            <div class="notif-menu-head">
              <span>Thông báo nhân viên</span>
              <small><?= (int)$bellCount ?> việc chờ</small>
            </div>
            <?php if ($staffBellItems): ?>
              <ul class="notif-menu-list">
                <?php foreach ($staffBellItems as $item): ?>
                  <li>
                    <a href="<?= e($item['href']) ?>">
                      <strong><?= e($item['title']) ?></strong>
                      <small><?= e($item['sub']) ?></small>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <div class="notif-menu-empty">Không có công việc mới cần xử lý.</div>
            <?php endif; ?>
            <a class="notif-menu-foot" href="<?= e($bellUrl) ?>">Xem tất cả thông báo →</a>
          </div>
        </div>
        <script>
        (function () {
          var btn = document.getElementById('staffBellBtn');
          var menu = document.getElementById('staffNotifMenu');
          if (!btn || !menu) return;
          function dongMenu() {
            menu.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
          }
          btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var mo = menu.hidden;
            menu.hidden = !mo;
            btn.setAttribute('aria-expanded', mo ? 'true' : 'false');
          });
          document.addEventListener('click', function (e) {
            if (!menu.hidden && !e.target.closest('.notif-wrap')) {
              dongMenu();
            }
          });
          document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !menu.hidden) {
              dongMenu();
            }
          });
        })();
        </script>
      <?php else: ?>
        <a class="icon-btn" href="<?= e($bellUrl) ?>" aria-label="<?= e($bellTitle) ?>" title="<?= e($bellTitle) ?>">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>
          </svg>
          <?php if ($bellCount > 0): ?><span class="badge"><?= $bellCount > 99 ? '99+' : (int) $bellCount ?></span><?php endif; ?>
        </a>
      <?php endif; ?>

      <?php if ($laKhach): ?>
      <a class="icon-btn" href="<?= BASE_URL ?>customer/gio-hang.php" aria-label="Giỏ hàng" title="Giỏ hàng">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M3 4h3l2 11h10l2-8H7"/><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/>
        </svg>
        <?php if ($cartCount > 0): ?><span class="badge"><?= $cartCount > 99 ? '99+' : (int) $cartCount ?></span><?php endif; ?>
      </a>
      <?php endif; ?>

      <div class="account">
        <button class="account-trigger" type="button" aria-label="Tài khoản của <?= e($tenUser) ?>" aria-haspopup="true">
          <span class="user-avatar"><?= e($chuCai) ?></span>
          <span class="user-text">
            <strong><?= e($tenUser) ?></strong>
            <small><?= e($nhanVaiTro) ?></small>
          </span>
        </button>
        <ul class="account-menu">
          <li><a href="<?= BASE_URL ?>both/ho-so.php">Hồ sơ &amp; mật khẩu</a></li>
          <?php if ($laKhach): ?>
            <li><a href="<?= BASE_URL ?>customer/don-hang.php">Đơn hàng của tôi</a></li>
            <li><a href="<?= BASE_URL ?>customer/thong-bao.php">Thông báo</a></li>
          <?php elseif ($laNhanVien): ?>
            <li><a href="<?= BASE_URL ?>staff/trang-chu.php">Trang chủ nhân viên</a></li>
            <li><a href="<?= BASE_URL ?>staff/thong-bao.php">Thông báo nhân viên</a></li>
          <?php elseif ($laAdmin): ?>
            <li><a href="<?= BASE_URL ?>admin/thong-ke.php">Tổng quan quản trị</a></li>
          <?php endif; ?>
          <li>
            <form action="<?= BASE_URL ?>both/logout.php" method="post">
              <button type="submit">Đăng xuất</button>
            </form>
          </li>
        </ul>
      </div>
    </div>
  <?php else: ?>
    <div class="actions">
      <a class="icon-btn" href="<?= e($bellUrl) ?>" aria-label="<?= e($bellTitle) ?>" title="<?= e($bellTitle) ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 20a2 2 0 0 0 4 0"/>
        </svg>
        <?php if ($bellCount > 0): ?><span class="badge"><?= $bellCount > 99 ? '99+' : (int) $bellCount ?></span><?php endif; ?>
      </a>
      <div class="auth-btns">
        <a class="btn-outline" href="<?= BASE_URL ?>both/login.php">Đăng nhập</a>
        <a class="btn-solid" href="<?= BASE_URL ?>both/signup.php">Đăng ký</a>
      </div>
    </div>
  <?php endif; ?>
</header>
