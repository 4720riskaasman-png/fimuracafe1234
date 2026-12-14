<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . $path) && !str_starts_with($path, '/api/')) return false;
require __DIR__ . '/api/index.php';
