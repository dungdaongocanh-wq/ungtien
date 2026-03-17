<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin() {
    if (empty($_SESSION['user_id'])) {
        header('Location: /ungtien/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        die('<div style="padding:40px;text-align:center;font-family:sans-serif">
             <h2>⛔ Không có quyền truy cập</h2>
             <a href="/ungtien/dashboard.php">← Quay lại</a></div>');
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}