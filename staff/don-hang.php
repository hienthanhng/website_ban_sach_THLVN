<?php
require_once("../both/auth_check.php");
requireRole(ROLE_STAFF);          // chỉ nhân viên mới vào được
include("../layout/header.php");
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/don-hang.css">

<div class="container">
    <?php include("../layout/sidebar.php"); ?>
    <div class="content">
        <h1>Quản lý đơn hàng</h1>
        <!-- Giao diện quản lý đơn hàng của nhân viên -->
    </div>
</div>

<?php include("../layout/footer.php"); ?>
