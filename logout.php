<?php
/**
 * Logout handler
 */

require_once 'config/config.php';
require_once 'includes/auth.php';

$auth = new Auth();
$auth->logout();

header('Location: index.php');
exit;
?>