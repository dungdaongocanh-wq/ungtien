<?php
session_start();
if (!empty($_SESSION['user_id'])) {
    header('Location: /ungtien/dashboard.php'); exit;
}
require_once 'includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? AND is_active=1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];
        header('Location: /ungtien/dashboard.php'); exit;
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không đúng!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đăng nhập - Ứng Tiền</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg,#1a73e8 0%,#0d47a1 100%); min-height:100vh; display:flex; align-items:center; }
.login-box { background:#fff; border-radius:16px; padding:40px; box-shadow:0 8px 32px rgba(0,0,0,.2); }
.login-logo { font-size:3rem; }
</style>
</head>
<body>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-4">
      <div class="login-box text-center">
        <div class="login-logo mb-2">💰</div>
        <h4 class="fw-bold mb-1">Ứng Tiền</h4>
        <p class="text-muted mb-4">Quản lý chi phí hàng tuần</p>
        <?php if($error): ?>
          <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <form method="POST">
          <div class="mb-3 text-start">
            <label class="form-label">Tên đăng nhập</label>
            <input type="text" name="username" class="form-control form-control-lg"
                   autofocus value="<?= htmlspecialchars($_POST['username']??'') ?>">
          </div>
          <div class="mb-4 text-start">
            <label class="form-label">Mật khẩu</label>
            <input type="password" name="password" class="form-control form-control-lg">
          </div>
          <button type="submit" class="btn btn-primary btn-lg w-100">
            Đăng nhập
          </button>
        </form>
        <p class="text-muted mt-3 small">Mật khẩu mặc định: <code>password</code></p>
      </div>
    </div>
  </div>
</div>
</body>
</html>