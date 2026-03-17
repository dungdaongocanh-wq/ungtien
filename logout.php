<?php
session_start();
session_destroy();
header('Location: /ungtien/login.php');
exit;