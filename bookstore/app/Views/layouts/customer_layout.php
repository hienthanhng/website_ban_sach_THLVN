<?php
/**
 * Khung trang cho khách hàng / khách vãng lai.
 * Biến nhận từ Controller::render(): $content (bắt buộc), $pageTitle, $currentPage, $showSidebar, $extraCss
 */
use App\Core\Session;

$pageTitle   ??= 'Trang chủ';
$currentPage ??= '';
$showSidebar ??= true;
$extraCss    ??= [];
$flash         = Session::pullFlash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> - <?= e(config('app.tagline')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;700&family=Lora:wght@700&display=swap">
  <link rel="stylesheet" href="<?= e(asset('css/common/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/common/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/common/layout.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/common/components.css')) ?>">
  <?php foreach ($extraCss as $css): ?>
  <link rel="stylesheet" href="<?= e(asset('css/' . $css)) ?>">
  <?php endforeach; ?>
</head>
<body>
  <?php partial('partials/header'); ?>

  <?php foreach ($flash as $type => $message): ?>
    <div class="flash flash-<?= e($type) ?>" role="alert"><?= e($message) ?></div>
  <?php endforeach; ?>

  <div class="layout">
    <?php if ($showSidebar): ?>
      <?php partial('partials/sidebar', ['currentPage' => $currentPage]); ?>
    <?php endif; ?>

    <?= $content ?>
  </div>

  <?php partial('partials/footer'); ?>
</body>
</html>
