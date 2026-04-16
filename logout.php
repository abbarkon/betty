<?php
require_once 'includes/bootstrap.php';
// Destroy user session but keep cart/favorites
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
header("Location: index.php");
exit();
