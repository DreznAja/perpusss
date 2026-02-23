<?php
$current_page = basename($_SERVER['PHP_SELF']);
$is_admin = isAdmin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Perpustakaan Digital' ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container navbar-container">
            <a href="<?= BASE_URL ?><?= $is_admin ? 'admin' : 'user' ?>/dashboard.php" class="navbar-brand">
                📚 Perpustakaan Digital
            </a>
            
            <ul class="navbar-menu">
                <?php if ($is_admin): ?>
                    <li>
                        <a href="<?= BASE_URL ?>admin/dashboard.php" 
                           class="navbar-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>admin/books.php" 
                           class="navbar-link <?= $current_page === 'books.php' ? 'active' : '' ?>">
                            Buku
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>admin/members.php" 
                           class="navbar-link <?= $current_page === 'members.php' ? 'active' : '' ?>">
                            Anggota
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>admin/borrowing.php" 
                           class="navbar-link <?= $current_page === 'borrowing.php' ? 'active' : '' ?>">
                            Peminjaman
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>admin/logs.php" 
                           class="navbar-link <?= $current_page === 'logs.php' ? 'active' : '' ?>">
                            Log Aktivitas
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="<?= BASE_URL ?>user/dashboard.php" 
                           class="navbar-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>user/books.php" 
                           class="navbar-link <?= $current_page === 'books.php' ? 'active' : '' ?>">
                            Katalog Buku
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>user/borrowing.php" 
                           class="navbar-link <?= $current_page === 'borrowing.php' ? 'active' : '' ?>">
                            Peminjaman Saya
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>user/profile.php" 
                           class="navbar-link <?= $current_page === 'profile.php' ? 'active' : '' ?>">
                            Profil
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a href="<?= BASE_URL ?>logout.php" class="navbar-link" 
                       onclick="return confirm('Yakin ingin logout?')">
                        Logout (<?= $_SESSION['nama'] ?>)
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    
    <main style="padding: 2rem 0; min-height: calc(100vh - 140px);">
