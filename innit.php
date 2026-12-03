<?php
ini_set('display_errors', '0');
session_set_cookie_params([
 'httponly' => true,
 'samesite' => 'Lax',
 'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();
if (!isset($_SESSION['favoris'])) {
 $_SESSION['favoris'] = [];
}
function h($s): string {
 return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
