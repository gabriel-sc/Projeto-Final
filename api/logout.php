<?php
require_once '../config/config.php';
require_once '../classes/Auth.php';

$auth = new Auth();

if ($auth->logout()) {
    header('Location: ../index.html');
} else {
    header('Location: ../dashboard.php?error=logout_failed');
}
exit;
?>
