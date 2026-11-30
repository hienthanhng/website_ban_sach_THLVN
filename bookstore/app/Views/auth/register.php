<main class="main auth-main">
  <section class="auth-panel">
    <h1>Đăng ký</h1>
    <form action="<?= e(url('dang-ky')) ?>" method="post">
      <?= csrf_field() ?>

      <label for="ho_ten">Họ và tên</label>
      <input id="ho_ten" name="ho_ten" type="text" required maxlength="100" autocomplete="name">

      <label for="email">Email</label>
      <input id="email" name="email" type="email" required autocomplete="email">

      <label for="mat_khau">Mật khẩu (ít nhất 8 ký tự)</label>
      <input id="mat_khau" name="mat_khau" type="password" required minlength="8" autocomplete="new-password">

      <label for="nhap_lai">Nhập lại mật khẩu</label>
      <input id="nhap_lai" name="nhap_lai" type="password" required minlength="8" autocomplete="new-password">

      <button class="btn-solid" type="submit">Tạo tài khoản</button>
    </form>
    <p class="auth-switch">Đã có tài khoản? <a href="<?= e(url('dang-nhap')) ?>">Đăng nhập</a></p>
  </section>
</main>
