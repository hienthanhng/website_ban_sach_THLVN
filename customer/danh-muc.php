<?php
// Trang khách ghé thăm xem được -> KHÔNG gọi checkSession().
include("../layout/header.php");

// Dữ liệu mẫu để làm giao diện trước. Khi làm backend thì thay bằng truy vấn CSDL.
$danhMuc = [
    ['ten' => 'Tên thể loại 1'],
    ['ten' => 'Tên thể loại 2'],
];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>css/danh-muc.css">

<div class="layout">
    <?php include("../layout/sidebar.php"); ?>

    <main class="main">
        <h1>Danh mục sách</h1>
        <div class="danh-muc-list">
            <?php foreach ($danhMuc as $dm): ?>
                <a class="danh-muc-item" href="#"><?= e($dm['ten']) ?></a>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<?php include("../layout/footer.php"); ?>
