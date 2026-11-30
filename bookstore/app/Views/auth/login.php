<main class="main auth-main">
  <section class="auth-panel">
    <h1>Đăng nhập</h1>
    <form action="<?= e(url('dang-nhap')) ?>" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

      <label for="email">Email</label>
      <input id="email" name="email" type="email" required autocomplete="email">

      <label for="mat_khau">Mật khẩu</label>
      <input id="mat_khau" name="mat_khau" type="password" required autocomplete="current-password">

      <button class="btn-solid" type="submit">Đăng nhập</button>
    </form>
    <p class="auth-switch">Chưa có tài khoản? <a href="<?= e(url('dang-ky')) ?>">Đăng ký</a></p>
  </section>
</main>
