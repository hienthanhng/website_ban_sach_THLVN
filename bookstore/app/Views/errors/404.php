<?php /** Trang lỗi 404 (độc lập, không dùng layout để tránh lỗi dây chuyền). */ ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>404 - Không tìm thấy trang</title>
  <link rel="stylesheet" href="<?= e(asset('css/common/variables.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/common/reset.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/common/components.css')) ?>">
  <style>.err{max-width:480px;margin:15vh auto;padding:32px;text-align:center;background:var(--white);border-radius:14px}.err h1{margin:0 0 8px;font-size:48px;color:var(--blue-900)}</style>
</head>
<body style="background:var(--blue-100)">
  <main class="err">
    <h1>404</h1>
    <h2>Không tìm thấy trang</h2>
    <p>Trang bạn tìm không tồn tại hoặc chưa được xây dựng.</p>
<?php if (!empty($message)): ?>    <p><small><?= e($message) ?></small></p>
<?php endif; ?>
    <a class="btn-solid" href="<?= e(url()) ?>">Về trang chủ</a>
  </main>
</body>
</html>
