<?php
/** Header: tự đổi theo trạng thái đăng nhập (khách vãng lai / khách hàng).
 *  Mỗi trang nạp file này ở ĐẦU trang, và nạp layout/footer.php ở cuối trang. */
require_once __DIR__ . "/../db.php";
require_once __DIR__ . "/../functions.php";

// >>> ĐIỀN TÊN VÀ SLOGAN WEBSITE (trước đây lấy từ config('app.name'), config('app.tagline')) <<<
if (!defined('APP_NAME'))    define('APP_NAME', 'NHÓM 4');
if (!defined('APP_TAGLINE')) define('APP_TAGLINE', 'Nhà sách trực tuyến');

$daDangNhap = !empty($_SESSION['user_id']);
$tenUser    = $_SESSION['fullname'] ?? ($_SESSION['username'] ?? '');
$laKhach    = ($_SESSION['role'] ?? '') === ROLE_CUSTOMER;   // chỉ khách hàng mới có giỏ hàng, đơn hàng
$cartCount  = array_sum((array) ($_SESSION['cart'] ?? []));
$laAdmin    = ($_SESSION['role'] ?? '') === ROLE_ADMIN;   // đang là quản trị viên?
$soCho      = 0;   // số sách chờ duyệt (hiện trên chuông, chỉ admin)
$chuCai     = '';  // chữ cái đầu của tên, ví dụ "Đặng Công Thịnh" -> "CT"
if ($laAdmin) {
    $rs    = $conn->query("SELECT COUNT(*) FROM Sach WHERE TrangThaiDuyet = 'cho duyet'");
    $soCho = $rs ? (int) $rs->fetch_row()[0] : 0;
    foreach (array_slice(preg_split('/\s+/u', trim($tenUser), -1, PREG_SPLIT_NO_EMPTY) ?: [], -2) as $tu) {
        $chuCai .= mb_strtoupper(mb_substr($tu, 0, 1, 'UTF-8'), 'UTF-8');
    }
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700&family=Lora:wght@400;600;700&display=swap">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/style.css">
  <?php if ($laAdmin): ?><link rel="stylesheet" href="<?= BASE_URL ?>css/admin-chung.css"><?php endif; ?>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= BASE_URL ?>index.php">
    <?= e(APP_NAME) ?>
    <small><?= e(APP_TAGLINE) ?></small>
  </a>

  <form class="search" role="search" action="<?= BASE_URL ?>customer/tim-kiem.php" method="get">
    <select name="the_loai" aria-label="Thể loại">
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
           value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>"
           placeholder="Tìm tên sách, tác giả..." aria-label="Tìm kiếm">
    <button type="submit">Tìm</button>
  </form>

  <?php if ($daDangNhap): ?>
    <!-- ĐÃ ĐĂNG NHẬP: giỏ hàng (chỉ khách hàng) + menu tài khoản -->
    <div class="actions">
      <?php if ($laKhach): ?>
      <a class="icon-btn" href="<?= BASE_URL ?>customer/gio-hang.php" aria-label="Giỏ hàng">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M3 4h3l2 11h10l2-8H7"/><circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/>
        </svg>
        <?php if ($cartCount > 0): ?><span class="badge"><?= (int) $cartCount ?></span><?php endif; ?>
      </a>
      <?php endif; ?>

      <?php if ($laAdmin): ?>
      <!-- QUẢN TRỊ VIÊN: chuông thông báo + tên + nút Đăng xuất -->
      <a class="bell" href="<?= BASE_URL ?>both/thong-bao.php" title="Thông báo" aria-label="Thông báo">🔔<?php if ($soCho > 0): ?><em><?= $soCho ?></em><?php endif; ?></a>
      <div class="admin-user">
        <span class="admin-avatar"><?= e($chuCai) ?></span>
        <span class="admin-text">
          <strong><?= e($tenUser) ?></strong>
          <small>admin</small>
        </span>
      </div>
      <a class="btn-logout" href="<?= BASE_URL ?>both/logout.php">Đăng xuất</a>
      <?php else: ?>

      <div class="account">
        <button class="icon-btn" type="button" aria-label="Tài khoản của <?= e($tenUser) ?>" aria-haspopup="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 15-5 16 0"/>
          </svg>
        </button>
        <ul class="account-menu">
          <li><a href="<?= BASE_URL ?>both/ho-so.php">Hồ sơ</a></li>
          <?php if ($laKhach): ?>
          <li><a href="<?= BASE_URL ?>customer/don-hang.php">Đơn hàng</a></li>
          <?php endif; ?>
          <li>
            <form action="<?= BASE_URL ?>both/logout.php" method="post">
              <button type="submit">Đăng xuất</button>
            </form>
          </li>
        </ul>
      </div>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <!-- KHÁCH VÃNG LAI: không có giỏ hàng / tài khoản -->
    <div class="auth-btns">
      <a class="btn-outline" href="<?= BASE_URL ?>both/login.php">Đăng nhập</a>
      <a class="btn-solid" href="<?= BASE_URL ?>both/signup.php">Đăng ký</a>
    </div>
  <?php endif; ?>
</header>