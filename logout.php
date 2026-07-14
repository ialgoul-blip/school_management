<?php
session_start();
session_destroy();

// حذف الكوكيز
setcookie('user_email', '', time() - 3600, "/");
setcookie('user_password', '', time() - 3600, "/");

header("Location: login.php");
exit();
?>