<?php
require_once("../both/auth_check.php");
requireRole(ROLE_ADMIN);          // chỉ quản trị viên mới vào được
include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/thong-ke.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1>Thống kê</h1>
        <!-- Giao diện thống kê của quản trị viên -->
    </main>
</div>

<?php include("../layout/footer.php"); ?>
