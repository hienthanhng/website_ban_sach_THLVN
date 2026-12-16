<?php
/* ĐẦU TRANG NHÂN VIÊN (dùng chung header & sidebar thống nhất của cả 3 vai trò). */
require_once __DIR__ . '/du-lieu.php';

$tieuDe   = isset($tieuDe) ? $tieuDe : 'Trang chủ nhân viên';
$extraCss = ['css/staff.css', 'css/staff-extra.css'];

include dirname(__DIR__, 2) . '/layout/header.php';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/staff.exam.css" media="print">

<div class="layout staff-page">
    <?php include dirname(__DIR__, 2) . '/layout/sidebar.php'; ?>

    <main class="main">
<?php if (!$nhanVien['coHoSo']): ?>
        <div class="alert error">Tài khoản đang đăng nhập chưa có hồ sơ trong bảng <b>NhanVien</b> (MaNhanVien = <?= (int)$nhanVien['ma'] ?>), nên không thể lập phiếu hay xử lý đơn. Hãy thêm hồ sơ nhân viên cho tài khoản này hoặc đăng nhập tài khoản nhân viên khác.</div>
<?php endif; ?>
        <?php if (empty($khongTieuDe)): ?>
            <div class="page-title">
                <h1><?= e($tieuDe) ?></h1>
                <?php if (!empty($moTa)): ?><p><?= e($moTa) ?></p><?php endif; ?>
            </div>
        <?php endif; ?>
