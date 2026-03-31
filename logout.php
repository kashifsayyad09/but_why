<?php
// logout.php
require_once __DIR__ . '/includes/functions.php';
logoutUser();
header('Location: ' . APP_URL . '/index.php?success=' . urlencode('You have been logged out.'));
exit;
