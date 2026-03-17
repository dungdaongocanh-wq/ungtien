<?php
requireLogin();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ứng Tiền - Quản Lý Chi Phí</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<link href="/ungtien/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="/ungtien/dashboard.php">
      <i class="bi bi-cash-stack"></i> Ứng Tiền
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMain">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage==='nhap'?'active':'' ?>" href="/ungtien/nhap.php">
            <i class="bi bi-table"></i> Nhập Chi Phí
          </a>
        </li>
        <?php if(isAdmin()): ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage==='duyet'?'active':'' ?>" href="/ungtien/duyet.php">
            <i class="bi bi-check2-circle"></i> Duyệt
          </a>
        </li>
        <?php endif; ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage==='bangke'?'active':'' ?>" href="/ungtien/bangke.php">
            <i class="bi bi-file-earmark-text"></i> Bảng Kê Tuần
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage==='baocao'?'active':'' ?>" href="/ungtien/baocao.php">
            <i class="bi bi-bar-chart"></i> Báo Cáo Tháng
          </a>
        </li>
        <?php if(isAdmin()): ?>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage==='customers'?'active':'' ?>" href="/ungtien/customers.php">
            <i class="bi bi-people"></i> Khách Hàng
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage==='users'?'active':'' ?>" href="/ungtien/users.php">
            <i class="bi bi-person-gear"></i> Users
          </a>
        </li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle"></i>
            <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>
            <span class="badge bg-<?= isAdmin()?'warning':'info' ?> ms-1">
              <?= isAdmin()?'Admin':'Staff' ?>
            </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="/ungtien/logout.php">
              <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="container-fluid mt-3">