<?php
// Redirect kompatibilitas agar /fimura-cafe/admin.php tetap langsung menuju Login / Dashboard
require_once __DIR__ . '/config.php';
header('Location: ' . BASE_URL . (!empty($_SESSION['fimura_user']) ? '/dashboard/index.php' : '/login.php'));
exit;
