<?php
session_start();
session_unset();
session_destroy();
header('Location: /saa/login.php');
exit;
?>
