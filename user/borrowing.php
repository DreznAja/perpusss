<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireUser();

$page_title = 'Peminjaman Saya';
$user_id = $_SESSION['user_id'];

// Get filter
$filter = isset($_GET['filter']) ? clean($_GET['filter']) : 'all';

// Build query
$where = "p.user_id = $user_id";
if ($filter !== 'all') {
    $where .= " AND p.status = '$filter'";
}

$query = "
    SELECT p.*, b.judul, b.penulis, b.cover_image, b.penerbit,
           DATEDIFF(p.tanggal_harus_kembali, CURDATE()) as days_left
    FROM peminjaman p
    JOIN buku b ON p.buku_id = b.id
    WHERE $where
    ORDER BY p.created_at DESC
";
$borrowings = $conn->query($query);

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Peminjaman Saya</h1>
        <p class="page-subtitle">Kelola peminjaman buku Anda</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <!-- Filter Tabs -->
    <div class="card mb-4">
        <div class="card-body">
            <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>">
                    Semua
                </a>
                <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-warning' : 'btn-outline' ?>">
                    Pending
                </a>
                <a href="?filter=dipinjam" class="btn <?= $filter === 'dipinjam' ? 'btn-primary' : 'btn-outline' ?>">
                    Sedang Dipinjam
                </a>
                <a href="?filter=menunggu_konfirmasi_pengembalian" class="btn <?= $filter === 'menunggu_konfirmasi_pengembalian' ? 'btn-info' : 'btn-outline' ?>">
                    Menunggu Konfirmasi
                </a>
                <a href="?filter=dikembalikan" class="btn <?= $filter === 'dikembalikan' ? 'btn-success' : 'btn-outline' ?>">
                    Dikembalikan
                </a>
                <a href="?filter=ditolak" class="btn <?= $filter === 'ditolak' ? 'btn-danger' : 'btn-outline' ?>">
                    Ditolak
                </a>
            </div>
        </div>
    </div>

    <!-- Borrowings List -->
    <?php if ($borrowings->num_rows > 0): ?>
        <div class="row">
            <?php while ($row = $borrowings->fetch_assoc()): ?>
                <div class="col-md-12 mb-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-2">
                                    <?php if ($row['cover_image']): ?>
                                        <img src="<?= BASE_URL . $row['cover_image'] ?>" alt="<?= $row['judul'] ?>" 
                                             style="width: 100%; height: auto; border-radius: var(--radius-md);">
                                    <?php else: ?>
                                        <div style="width: 100%; height: 150px; display: flex; align-items: center; justify-content: center; background: var(--gray-200); border-radius: var(--radius-md);">
                                            <span style="font-size: 3rem;">📖</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-7">
                                    <h4 style="margin-bottom: 0.5rem;"><?= $row['judul'] ?></h4>
                                    <p style="color: var(--gray-600); margin-bottom: 1rem;">
                                        oleh <?= $row['penulis'] ?> • <?= $row['penerbit'] ?>
                                    </p>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Kode Peminjaman:</strong> <?= $row['kode_peminjaman'] ?>
                                            </div>
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Tanggal Pinjam:</strong> <?= formatDate($row['tanggal_pinjam']) ?>
                                            </div>
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Harus Kembali:</strong> <?= formatDate($row['tanggal_harus_kembali']) ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <?php if ($row['tanggal_kembali']): ?>
                                                <div style="margin-bottom: 0.5rem;">
                                                    <strong>Tanggal Kembali:</strong> <?= formatDate($row['tanggal_kembali']) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($row['denda'] > 0): ?>
                                                <div style="margin-bottom: 0.5rem;">
                                                    <strong>Denda:</strong> <span style="color: var(--danger);"><?= formatRupiah($row['denda']) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Status:</strong> <?= getStatusBadge($row['status']) ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <?php if ($row['status'] === 'dipinjam' && $row['days_left'] < 0): ?>
                                        <div class="alert alert-danger" style="margin-top: 1rem; margin-bottom: 0;">
                                            Terlambat <?= abs($row['days_left']) ?> hari! Segera kembalikan buku.
                                        </div>
                                    <?php elseif ($row['status'] === 'dipinjam' && $row['days_left'] <= 2): ?>
                                        <div class="alert alert-warning" style="margin-top: 1rem; margin-bottom: 0;">
                                            Batas pengembalian <?= $row['days_left'] ?> hari lagi
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-3" style="display: flex; flex-direction: column; justify-content: center; gap: 0.5rem;">
                                    <?php if ($row['status'] === 'dipinjam'): ?>
                                        <form action="return-request.php" method="POST" onsubmit="return confirm('Yakin ingin mengajukan pengembalian buku ini?')">
                                            <input type="hidden" name="peminjaman_id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-block">
                                                Ajukan Pengembalian
                                            </button>
                                        </form>
                                    <?php elseif ($row['status'] === 'pending'): ?>
                                        <div class="alert alert-info" style="margin: 0;">
                                            Menunggu persetujuan admin
                                        </div>
                                    <?php elseif ($row['status'] === 'menunggu_konfirmasi_pengembalian'): ?>
                                        <div class="alert alert-info" style="margin: 0;">
                                            Menunggu konfirmasi pengembalian dari admin
                                        </div>
                                    <?php elseif ($row['status'] === 'dikembalikan'): ?>
                                        <div class="alert alert-success" style="margin: 0;">
                                            Buku telah dikembalikan
                                        </div>
                                    <?php elseif ($row['status'] === 'ditolak'): ?>
                                        <div class="alert alert-danger" style="margin: 0;">
                                            Peminjaman ditolak
                                        </div>
                                    <?php endif; ?>
                                </div>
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
                    Tidak ada data peminjaman
                </p>
                <a href="books.php" class="btn btn-primary mt-3">Jelajahi Katalog Buku</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
