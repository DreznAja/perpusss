<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Admin Dashboard';

// Get statistics
$stats = [];

// Total books
$stats['total_books'] = $conn->query("SELECT COUNT(*) as count FROM buku")->fetch_assoc()['count'];

// Total members
$stats['total_members'] = $conn->query("SELECT COUNT(*) as count FROM anggota WHERE status = 'aktif'")->fetch_assoc()['count'];

// Active borrowings
$stats['active_borrowings'] = $conn->query("SELECT COUNT(*) as count FROM peminjaman WHERE status = 'dipinjam'")->fetch_assoc()['count'];

// Pending requests
$stats['pending_requests'] = $conn->query("SELECT COUNT(*) as count FROM peminjaman WHERE status = 'pending'")->fetch_assoc()['count'];

// Overdue borrowings
$stats['overdue'] = $conn->query("SELECT COUNT(*) as count FROM peminjaman WHERE status = 'dipinjam' AND tanggal_harus_kembali < CURDATE()")->fetch_assoc()['count'];

// Return requests
$stats['return_requests'] = $conn->query("SELECT COUNT(*) as count FROM peminjaman WHERE status = 'menunggu_konfirmasi_pengembalian'")->fetch_assoc()['count'];

// Recent activities
$recent_activities = $conn->query("
    SELECT l.*, u.nama, u.username
    FROM log_aktivitas l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT 10
");

// Recent borrowings
$recent_borrowings = $conn->query("
    SELECT p.*, u.nama as user_nama, b.judul
    FROM peminjaman p
    JOIN users u ON p.user_id = u.id
    JOIN buku b ON p.buku_id = b.id
    ORDER BY p.created_at DESC
    LIMIT 5
");

// Popular books
$popular_books = $conn->query("
    SELECT b.judul, b.penulis, COUNT(p.id) as total_pinjam
    FROM buku b
    LEFT JOIN peminjaman p ON b.id = p.buku_id
    GROUP BY b.id
    ORDER BY total_pinjam DESC
    LIMIT 5
");

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Dashboard Admin</h1>
        <p class="page-subtitle">Selamat datang, <?= $_SESSION['nama'] ?>!</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h3>Total Buku</h3>
                <div class="stats-value"><?= $stats['total_books'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Total Anggota</h3>
                <div class="stats-value"><?= $stats['total_members'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Sedang Dipinjam</h3>
                <div class="stats-value"><?= $stats['active_borrowings'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <h3>Pending Request</h3>
                <div class="stats-value"><?= $stats['pending_requests'] ?></div>
            </div>
        </div>
    </div>

    <!-- Alert Cards -->
    <?php if ($stats['overdue'] > 0 || $stats['return_requests'] > 0): ?>
        <div class="row mb-4">
            <?php if ($stats['overdue'] > 0): ?>
                <div class="col-md-6">
                    <div class="alert alert-danger">
                        <strong>Perhatian!</strong> Ada <?= $stats['overdue'] ?> peminjaman yang terlambat.
                        <a href="borrowing.php?filter=overdue" style="color: inherit; text-decoration: underline;">Lihat Detail</a>
                    </div>
                </div>
            <?php endif; ?>
            <?php if ($stats['return_requests'] > 0): ?>
                <div class="col-md-6">
                    <div class="alert alert-info">
                        <strong>Info!</strong> Ada <?= $stats['return_requests'] ?> permintaan pengembalian menunggu konfirmasi.
                        <a href="borrowing.php?filter=menunggu_konfirmasi_pengembalian" style="color: inherit; text-decoration: underline;">Lihat Detail</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Recent Borrowings -->
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h3 style="margin: 0;">Peminjaman Terbaru</h3>
                </div>
                <div class="card-body">
                    <?php if ($recent_borrowings->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Anggota</th>
                                        <th>Buku</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $recent_borrowings->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $row['kode_peminjaman'] ?></td>
                                            <td><?= $row['user_nama'] ?></td>
                                            <td><?= $row['judul'] ?></td>
                                            <td><?= getStatusBadge($row['status']) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="text-align: center; padding-top: 1rem;">
                            <a href="borrowing.php" class="btn btn-outline">Lihat Semua</a>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--gray-500); padding: 2rem;">
                            Belum ada peminjaman
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Popular Books -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0;">Buku Terpopuler</h3>
                </div>
                <div class="card-body">
                    <?php if ($popular_books->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Judul</th>
                                        <th>Penulis</th>
                                        <th>Total Pinjam</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $popular_books->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $row['judul'] ?></td>
                                            <td><?= $row['penulis'] ?></td>
                                            <td><span class="badge badge-primary"><?= $row['total_pinjam'] ?>x</span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--gray-500); padding: 2rem;">
                            Belum ada data
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0;">Aktivitas Terbaru</h3>
                </div>
                <div class="card-body">
                    <?php if ($recent_activities->num_rows > 0): ?>
                        <div style="max-height: 600px; overflow-y: auto;">
                            <?php while ($row = $recent_activities->fetch_assoc()): ?>
                                <div style="padding: 1rem; border-bottom: 1px solid var(--gray-200);">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                        <strong><?= $row['aktivitas'] ?></strong>
                                        <small style="color: var(--gray-500);">
                                            <?= date('d/m/Y H:i', strtotime($row['created_at'])) ?>
                                        </small>
                                    </div>
                                    <div style="font-size: 0.875rem; color: var(--gray-600);">
                                        <?= $row['deskripsi'] ?>
                                    </div>
                                    <?php if ($row['nama']): ?>
                                        <div style="font-size: 0.8125rem; color: var(--gray-500); margin-top: 0.25rem;">
                                            oleh <?= $row['nama'] ?> (<?= $row['username'] ?>)
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        <div style="text-align: center; padding-top: 1rem;">
                            <a href="logs.php" class="btn btn-outline">Lihat Semua Log</a>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--gray-500); padding: 2rem;">
                            Belum ada aktivitas
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0;">Aksi Cepat</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <a href="books.php?action=add" class="btn btn-primary">
                            Tambah Buku Baru
                        </a>
                        <a href="borrowing.php?filter=pending" class="btn btn-warning">
                            Lihat Pending Request (<?= $stats['pending_requests'] ?>)
                        </a>
                        <a href="borrowing.php?filter=menunggu_konfirmasi_pengembalian" class="btn btn-info">
                            Konfirmasi Pengembalian (<?= $stats['return_requests'] ?>)
                        </a>
                        <a href="members.php" class="btn btn-secondary">
                            Kelola Anggota
                        </a>
                        <a href="logs.php" class="btn btn-outline">
                            Lihat Log Aktivitas
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
