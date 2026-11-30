<?php
/** Menu trái. Cần $currentPage để tô màu mục đang chọn. */
$menu = [
    'home'          => ['',           'Trang chủ'],
    'categories'    => ['danh-muc',   'Danh mục'],
    'promotions'    => ['khuyen-mai', 'Khuyến mãi'],
    'notifications' => ['thong-bao',  'Thông báo'],
    'contact'       => ['lien-he',    'Liên hệ'],   // mục cuối luôn nằm đáy menu (CSS :last-child)
];
?>
<nav class="side" aria-label="Menu chính">
  <?php foreach ($menu as $key => [$path, $label]): ?>
    <a class="nav-item<?= $key === $currentPage ? ' active' : '' ?>"
       href="<?= e(url($path)) ?>"
       <?= $key === $currentPage ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
