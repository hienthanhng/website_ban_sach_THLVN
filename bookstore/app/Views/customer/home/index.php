<?php
/** Nội dung trang chủ (được bọc bởi layouts/customer_layout.php). */
?>
<main class="main">
  <section class="banner">
    <h2><?= e($banner['title']) ?></h2>
    <p><?= e($banner['description']) ?></p>
    <a class="banner-btn" href="<?= e($banner['link']) ?>">Xem ngay</a>
  </section>

  <ul class="trust">
    <li>Miễn phí vận chuyển từ <?= e(config('app.freeship_min')) ?>đ</li>
    <li>Đổi trả trong 7 ngày</li>
    <li>Thanh toán an toàn</li>
  </ul>

  <section class="panel">
    <div class="tabs">
      <?php foreach ($tabs as $key => $info): ?>
        <a class="tab<?= $key === $tab ? ' active' : '' ?>"
           href="?tab=<?= e($key) ?>"
           <?= $key === $tab ? 'aria-current="true"' : '' ?>><?= e($info['label']) ?></a>
      <?php endforeach; ?>
      <a class="more" href="<?= e(url('danh-muc')) ?>?tab=<?= e($tab) ?>">Xem tất cả</a>
    </div>

    <?php if ($books): ?>
      <div class="grid">
        <?php foreach ($books as $book): ?>
          <?php partial('partials/book-card', ['book' => $book]); ?>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p>Chưa có sách trong mục này.</p>
    <?php endif; ?>

    <?php if ($hasMore): ?>
      <div class="pagination">
        <a class="load-more" href="?tab=<?= e($tab) ?>&amp;page=<?= $page + 1 ?>">Xem thêm sách</a>
      </div>
    <?php endif; ?>
  </section>
</main>
