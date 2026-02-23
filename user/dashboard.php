<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireUser();

$page_title = 'Dashboard User';
$user_id = $_SESSION['user_id'];

// Get user stats
$stats_query = "
    SELECT 
        COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) as active_borrowing,
        COUNT(CASE WHEN status = 'dikembalikan' THEN 1 END) as returned,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
        COUNT(*) as total
    FROM peminjaman 
    WHERE user_id = $user_id
";
$stats = $conn->query($stats_query)->fetch_assoc();

// Get active borrowings
$active_query = "
    SELECT p.*, b.judul, b.penulis, b.cover_image,
           DATEDIFF(p.tanggal_harus_kembali, CURDATE()) as days_left
    FROM peminjaman p
    JOIN buku b ON p.buku_id = b.id
    WHERE p.user_id = $user_id AND p.status = 'dipinjam'
    ORDER BY p.tanggal_harus_kembali ASC
    LIMIT 5
";
$active_borrowings = $conn->query($active_query);

// Get recent history
$history_query = "
    SELECT p.*, b.judul, b.penulis, b.cover_image
    FROM peminjaman p
    JOIN buku b ON p.buku_id = b.id
    WHERE p.user_id = $user_id AND p.status IN ('dikembalikan', 'ditolak')
    ORDER BY p.updated_at DESC
    LIMIT 5
";
$recent_history = $conn->query($history_query);

// Get member info
$member_query = "SELECT * FROM anggota WHERE user_id = $user_id";
$member = $conn->query($member_query)->fetch_assoc();

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Dashboard</h1>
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
                <h3>Sedang Dipinjam</h3>
                <div class="stats-value"><?= $stats['active_borrowing'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Menunggu Persetujuan</h3>
                <div class="stats-value"><?= $stats['pending'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Sudah Dikembalikan</h3>
                <div class="stats-value"><?= $stats['returned'] ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <h3>Total Peminjaman</h3>
                <div class="stats-value"><?= $stats['total'] ?></div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Active Borrowings -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h3 style="margin: 0;">Buku yang Sedang Dipinjam</h3>
                </div>
                <div class="card-body">
                    <?php if ($active_borrowings->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Buku</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Harus Kembali</th>
                                        <th>Sisa Hari</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $active_borrowings->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <strong><?= $row['judul'] ?></strong><br>
                                                <small style="color: var(--gray-600);"><?= $row['penulis'] ?></small>
                                            </td>
                                            <td><?= formatDate($row['tanggal_pinjam']) ?></td>
                                            <td><?= formatDate($row['tanggal_harus_kembali']) ?></td>
                                            <td>
                                                <?php if ($row['days_left'] < 0): ?>
                                                    <span class="badge badge-danger">Terlambat <?= abs($row['days_left']) ?> hari</span>
                                                <?php elseif ($row['days_left'] <= 2): ?>
                                                    <span class="badge badge-warning"><?= $row['days_left'] ?> hari lagi</span>
                                                <?php else: ?>
                                                    <span class="badge badge-success"><?= $row['days_left'] ?> hari lagi</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="borrowing.php" class="btn btn-sm btn-primary">Detail</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="text-align: center; padding-top: 1rem;">
                            <a href="borrowing.php" class="btn btn-outline">Lihat Semua Peminjaman</a>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 2rem;">
                            <p style="color: var(--gray-500);">Tidak ada buku yang sedang dipinjam</p>
                            <a href="books.php" class="btn btn-primary mt-3">Jelajahi Katalog Buku</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent History -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0;">Riwayat Terbaru</h3>
                </div>
                <div class="card-body">
                    <?php if ($recent_history->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Buku</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Tanggal Kembali</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $recent_history->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <strong><?= $row['judul'] ?></strong><br>
                                                <small style="color: var(--gray-600);"><?= $row['penulis'] ?></small>
                                            </td>
                                            <td><?= formatDate($row['tanggal_pinjam']) ?></td>
                                            <td><?= $row['tanggal_kembali'] ? formatDate($row['tanggal_kembali']) : '-' ?></td>
                                            <td><?= getStatusBadge($row['status']) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--gray-500); padding: 2rem;">
                            Belum ada riwayat peminjaman
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Member Info -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0;">Informasi Anggota</h3>
                </div>
                <div class="card-body">
                    <?php if ($member): ?>
                        <div style="margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                Nomor Anggota
                            </label>
                            <div style="font-size: 1.25rem; color: var(--primary); font-weight: 700;">
                                <?= $member['nomor_anggota'] ?>
                            </div>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                Nama
                            </label>
                            <div><?= $_SESSION['nama'] ?></div>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                Email
                            </label>
                            <div><?= $member['email'] ?></div>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                Telepon
                            </label>
                            <div><?= $member['telepon'] ?></div>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                Tanggal Daftar
                            </label>
                            <div><?= formatDate($member['tanggal_daftar']) ?></div>
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                Status
                            </label>
                            <div><?= getStatusBadge($member['status']) ?></div>
                        </div>
                        
                        <a href="profile.php" class="btn btn-primary btn-block mt-3">Edit Profil</a>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--gray-500);">
                            Data anggota tidak ditemukan
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-4">
                <div class="card-header">
                    <h3 style="margin: 0;">Aksi Cepat</h3>
                </div>
                <div class="card-body">
                    <a href="books.php" class="btn btn-primary btn-block mb-2">
                        Jelajahi Katalog Buku
                    </a>
                    <a href="borrowing.php" class="btn btn-secondary btn-block mb-2">
                        Lihat Peminjaman Saya
                    </a>
                    <a href="profile.php" class="btn btn-outline btn-block">
                        Edit Profil Saya
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
