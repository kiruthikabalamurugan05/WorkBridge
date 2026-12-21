<?php
session_start();

$_SESSION = [];
session_destroy();

header("Location: /workbridge/auth/login.php");
exit();
?>