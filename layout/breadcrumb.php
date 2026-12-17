<?php
/** Thanh điều hướng: Trang chủ > Danh mục > ...
 *  Cách dùng: ở trang con, TRƯỚC khi include file này, khai báo:
 *      $breadcrumb = [
 *          ['Trang chủ', 'trangchu.php'],
 *          ['Danh mục',  'customer/danh-muc.php'],
 *          ['Văn học',   null],            // mục cuối (trang hiện tại): để null, không có link
 *      ];
 *  Đặt dòng include ngay đầu thẻ <main>. */
if (empty($breadcrumb) || !is_array($breadcrumb)) {
    return;
}
$tongMuc = count($breadcrumb);
?>
<nav class="breadcrumb" aria-label="Đường dẫn">
    <ol>
        <?php foreach ($breadcrumb as $i => [$ten, $duongDan]): ?>
            <?php $laCuoi = ($i === $tongMuc - 1) || $duongDan === null; ?>
            <li<?= $laCuoi ? ' aria-current="page"' : '' ?>>
                <?php if ($laCuoi): ?>
                    <span><?= e($ten) ?></span>
                <?php else: ?>
                    <a href="<?= BASE_URL . e($duongDan) ?>"><?= e($ten) ?></a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
