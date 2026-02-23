<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Kelola Buku';

// Get search parameter
$search = isset($_GET['search']) ? clean($_GET['search']) : '';

// Build query
$where = "1=1";
if ($search) {
    $where .= " AND (judul LIKE '%$search%' OR penulis LIKE '%$search%' OR kode_buku LIKE '%$search%')";
}

$query = "SELECT * FROM buku WHERE $where ORDER BY created_at DESC";
$books = $conn->query($query);

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 class="page-title">Kelola Buku</h1>
                <p class="page-subtitle">Manajemen koleksi buku perpustakaan</p>
            </div>
            <a href="book-form.php" class="btn btn-primary">+ Tambah Buku</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <!-- Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-10">
                    <input type="text" class="form-control" name="search" 
                           placeholder="Cari judul, penulis, atau kode buku..." 
                           value="<?= $search ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-block">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Books Table -->
    <div class="card">
        <div class="card-body">
            <?php if ($books->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table" id="booksTable">
                        <thead>
                            <tr>
                                <th>Cover</th>
                                <th>Kode</th>
                                <th>Judul</th>
                                <th>Penulis</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($book = $books->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php if ($book['cover_image']): ?>
                                            <img src="<?= BASE_URL . $book['cover_image'] ?>" alt="<?= $book['judul'] ?>" 
                                                 style="width: 50px; height: 70px; object-fit: cover; border-radius: var(--radius-sm);">
                                        <?php else: ?>
                                            <div style="width: 50px; height: 70px; background: var(--gray-200); border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center;">
                                                📖
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $book['kode_buku'] ?></td>
                                    <td>
                                        <strong><?= $book['judul'] ?></strong><br>
                                        <small style="color: var(--gray-600);"><?= $book['penerbit'] ?> (<?= $book['tahun_terbit'] ?>)</small>
                                    </td>
                                    <td><?= $book['penulis'] ?></td>
                                    <td><span class="badge badge-primary"><?= $book['kategori'] ?></span></td>
                                    <td><?= $book['stok_tersedia'] ?> / <?= $book['stok_total'] ?></td>
                                    <td><?= getStatusBadge($book['status']) ?></td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <a href="book-form.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
                                            <form action="book-actions.php" method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $book['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--gray-500); padding: 3rem;">
                    Tidak ada buku yang ditemukan
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
