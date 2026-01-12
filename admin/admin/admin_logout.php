<?php
session_start();
session_unset();
session_destroy();

// Chuyển hướng về trang admin login
header("Location: admin_login.php");
exit();
?>