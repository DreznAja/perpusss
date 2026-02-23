<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireUser();

$page_title = 'Katalog Buku';

// Get search and filter parameters
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$kategori = isset($_GET['kategori']) ? clean($_GET['kategori']) : '';

// Build query
$where = ["status = 'tersedia'"];
if ($search) {
    $where[] = "(judul LIKE '%$search%' OR penulis LIKE '%$search%' OR penerbit LIKE '%$search%')";
}
if ($kategori) {
    $where[] = "kategori = '$kategori'";
}

$where_clause = implode(' AND ', $where);
$query = "SELECT * FROM buku WHERE $where_clause ORDER BY created_at DESC";
$books = $conn->query($query);

// Get categories
$categories = $conn->query("SELECT DISTINCT kategori FROM buku WHERE kategori IS NOT NULL ORDER BY kategori");

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Katalog Buku</h1>
        <p class="page-subtitle">Jelajahi koleksi buku perpustakaan</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <!-- Search and Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Cari judul, penulis, atau penerbit..." 
                               value="<?= $search ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <select class="form-control" name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= $cat['kategori'] ?>" <?= $kategori === $cat['kategori'] ? 'selected' : '' ?>>
                                    <?= $cat['kategori'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-block">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Books Grid -->
    <?php if ($books->num_rows > 0): ?>
        <div class="row">
            <?php while ($book = $books->fetch_assoc()): ?>
                <div class="col-md-3 mb-4">
                    <div class="card book-card">
                        <?php if ($book['cover_image']): ?>
                            <img src="<?= BASE_URL . $book['cover_image'] ?>" alt="<?= $book['judul'] ?>" class="book-cover">
                        <?php else: ?>
                            <div class="book-cover" style="display: flex; align-items: center; justify-content: center; background: var(--gray-300);">
                                <span style="font-size: 3rem;">📖</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body book-info">
                            <h5 class="book-title"><?= $book['judul'] ?></h5>
                            <p class="book-author"><?= $book['penulis'] ?></p>
                            
                            <div style="margin-bottom: 1rem;">
                                <small style="color: var(--gray-600);">
                                    <?= $book['penerbit'] ?> (<?= $book['tahun_terbit'] ?>)
                                </small>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <span class="badge badge-primary"><?= $book['kategori'] ?></span>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <?php if ($book['stok_tersedia'] > 0): ?>
                                    <span class="badge badge-success">Tersedia: <?= $book['stok_tersedia'] ?></span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Habis</span>
                                <?php endif; ?>
                            </div>
                            
                            <div style="margin-top: auto;">
                                <a href="book-detail.php?id=<?= $book['id'] ?>" class="btn btn-primary btn-block btn-sm">
                                    Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body" style="text-align: center; padding: 3rem;">
                <p style="font-size: 1.25rem; color: var(--gray-500);">
                    Tidak ada buku yang ditemukan
                </p>
                <?php if ($search || $kategori): ?>
                    <a href="books.php" class="btn btn-primary mt-3">Reset Filter</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
