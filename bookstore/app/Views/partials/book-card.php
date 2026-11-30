<?php
/** Thẻ sách. Nhận $book từ partial('partials/book-card', ['book' => $b]). */
use App\Core\Auth;

$rating = max(0, min(5, (int) $book['DanhGia']));
$link   = url('sach/' . (int) $book['MaSach']);
?>
<article class="card">
  <a href="<?= e($link) ?>">
    <?php if (!empty($book['AnhBia'])): ?>
      <img class="cover" src="<?= e(asset('images/books/' . $book['AnhBia'])) ?>" alt="Bìa sách <?= e($book['TenSach']) ?>" loading="lazy">
    <?php else: ?>
      <div class="cover"></div>
    <?php endif; ?>
  </a>

  <h3 class="title"><a href="<?= e($link) ?>"><?= e($book['TenSach']) ?></a></h3>
  <p class="author"><?= e($book['TacGia']) ?></p>
  <div class="stars" aria-label="Đánh giá <?= $rating ?> sao"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></div>

  <div class="price">
    <b><?= e(format_money((int) $book['GiaBan'])) ?></b>
    <?php if (!empty($book['GiaGoc'])): ?><s><?= e(format_money((int) $book['GiaGoc'])) ?></s><?php endif; ?>
  </div>

  <?php if (Auth::check()): ?>
    <form action="<?= e(url('gio-hang/them')) ?>" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="ma_sach" value="<?= (int) $book['MaSach'] ?>">
      <input type="hidden" name="so_luong" value="1">
      <input type="hidden" name="redirect" value="/">
      <button class="add" type="submit">Thêm vào giỏ</button>
    </form>
  <?php else: ?>
    <a class="add" href="<?= e(url('dang-nhap') . '?redirect=' . urlencode('/sach/' . (int) $book['MaSach'])) ?>">Đăng nhập để mua</a>
  <?php endif; ?>
</article>
