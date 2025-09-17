<?php
session_start();
require_once 'classes/CAPTCHA.php';

// Gerar e exibir CAPTCHA
CAPTCHA::generate();
?>
