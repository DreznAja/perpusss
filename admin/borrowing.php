<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Kelola Peminjaman';

// Get filter
$filter = isset($_GET['filter']) ? clean($_GET['filter']) : 'all';

// Build query
$where = "1=1";
if ($filter === 'overdue') {
    $where = "p.status = 'dipinjam' AND p.tanggal_harus_kembali < CURDATE()";
} elseif ($filter !== 'all') {
    $where = "p.status = '$filter'";
}

$query = "
    SELECT p.*, u.nama as user_nama, u.username, b.judul, b.penulis, b.cover_image,
           a.nomor_anggota,
           DATEDIFF(p.tanggal_harus_kembali, CURDATE()) as days_left
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    LEFT JOIN anggota a ON u.id = a.user_id
    WHERE $where
    ORDER BY p.created_at DESC
";
$borrowings = $conn->query($query);

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Kelola Peminjaman</h1>
        <p class="page-subtitle">Manajemen peminjaman buku</p>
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
                <a href="?filter=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>">Semua</a>
                <a href="?filter=pending" class="btn <?= $filter === 'pending' ? 'btn-warning' : 'btn-outline' ?>">Pending</a>
                <a href="?filter=dipinjam" class="btn <?= $filter === 'dipinjam' ? 'btn-primary' : 'btn-outline' ?>">Dipinjam</a>
                <a href="?filter=menunggu_konfirmasi_pengembalian" class="btn <?= $filter === 'menunggu_konfirmasi_pengembalian' ? 'btn-info' : 'btn-outline' ?>">Menunggu Konfirmasi</a>
                <a href="?filter=overdue" class="btn <?= $filter === 'overdue' ? 'btn-danger' : 'btn-outline' ?>">Terlambat</a>
                <a href="?filter=dikembalikan" class="btn <?= $filter === 'dikembalikan' ? 'btn-success' : 'btn-outline' ?>">Dikembalikan</a>
                <a href="?filter=ditolak" class="btn <?= $filter === 'ditolak' ? 'btn-secondary' : 'btn-outline' ?>">Ditolak</a>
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
                                
                                <div class="col-md-6">
                                    <h4 style="margin-bottom: 0.5rem;"><?= $row['judul'] ?></h4>
                                    <p style="color: var(--gray-600); margin-bottom: 1rem;">
                                        oleh <?= $row['penulis'] ?>
                                    </p>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Kode:</strong> <?= $row['kode_peminjaman'] ?>
                                            </div>
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Peminjam:</strong> <?= $row['user_nama'] ?> (<?= $row['nomor_anggota'] ?>)
                                            </div>
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Tanggal Pinjam:</strong> <?= formatDate($row['tanggal_pinjam']) ?>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong>Harus Kembali:</strong> <?= formatDate($row['tanggal_harus_kembali']) ?>
                                            </div>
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
                                            Terlambat <?= abs($row['days_left']) ?> hari!
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4" style="display: flex; flex-direction: column; justify-content: center; gap: 0.5rem;">
                                    <?php if ($row['status'] === 'pending'): ?>
                                        <form action="borrowing-actions.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-block" 
                                                    onclick="return confirm('Setujui peminjaman ini?')">
                                                Setujui
                                            </button>
                                        </form>
                                        <form action="borrowing-actions.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-block" 
                                                    onclick="return confirm('Tolak peminjaman ini?')">
                                                Tolak
                                            </button>
                                        </form>
                                    <?php elseif ($row['status'] === 'menunggu_konfirmasi_pengembalian'): ?>
                                        <form action="borrowing-actions.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="confirm_return">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-success btn-block" 
                                                    onclick="return confirm('Konfirmasi pengembalian ini?')">
                                                Konfirmasi Pengembalian
                                            </button>
                                        </form>
                                        <form action="borrowing-actions.php" method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="reject_return">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-warning btn-block" 
                                                    onclick="return confirm('Tolak pengembalian ini?')">
                                                Tolak Pengembalian
                                            </button>
                                        </form>
                                    <?php elseif ($row['status'] === 'dipinjam'): ?>
                                        <div class="alert alert-info" style="margin: 0;">
                                            Sedang dipinjam
                                        </div>
                                    <?php elseif ($row['status'] === 'dikembalikan'): ?>
                                        <div class="alert alert-success" style="margin: 0;">
                                            Sudah dikembalikan
                                        </div>
                                    <?php elseif ($row['status'] === 'ditolak'): ?>
                                        <div class="alert alert-danger" style="margin: 0;">
                                            Ditolak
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
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
