<?php
require_once __DIR__ . '/../config.php';
require_login('admin');
$pdo = get_db();

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $chk = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE category_id = ?');
    $chk->execute([$id]);
    if ((int)$chk->fetchColumn() > 0) {
        set_flash('Kategori tidak dapat dihapus karena masih memiliki menu.', 'error');
    } else {
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        set_flash('Kategori berhasil dihapus.');
    }
    header('Location: ' . BASE_URL . '/menu/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $vkey = trim($_POST['video_key'] ?? 'kopi');
    if ($name !== '') {
        try {
            $pdo->prepare('INSERT INTO categories (name, slug, video_key) VALUES (?, ?, ?)')->execute([$name, slugify($name), $vkey]);
            set_flash("Kategori \"{$name}\" berhasil ditambahkan.");
        } catch (PDOException $e) {
            set_flash('Nama kategori sudah ada.', 'error');
        }
    }
}
header('Location: ' . BASE_URL . '/menu/index.php');
exit;
