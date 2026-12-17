Thư mục dùng chung cho mọi vai trò. Đặt vào đây:
  login.php, signup.php, logout.php, hồ sơ cá nhân, đổi mật khẩu, thông báo...
Các file đăng nhập/đăng ký nhóm đã có thì chép vào đây.
Sau khi đăng nhập thành công, nhớ gán:
  $_SESSION['user_id'], $_SESSION['username'], $_SESSION['fullname'], $_SESSION['role']
(giá trị role phải khớp ROLE_ADMIN / ROLE_STAFF / ROLE_CUSTOMER trong db.php)
