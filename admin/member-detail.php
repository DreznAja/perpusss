<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Detail Anggota';

$member_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get member data
$query = "
    SELECT u.id, u.nama, u.username, u.role, u.status as user_status,
           a.id as anggota_id, a.nomor_anggota, a.alamat, a.telepon, a.email, 
           a.tanggal_lahir, a.jenis_kelamin, a.tanggal_daftar, a.status, a.foto
    FROM users u
    LEFT JOIN anggota a ON u.id = a.user_id
    WHERE u.id = $member_id AND u.role = 'user'
";
$result = $conn->query($query);

if ($result->num_rows === 0) {
    setFlash('danger', 'Anggota tidak ditemukan');
    redirect('admin/members.php');
}

$member = $result->fetch_assoc();

// Get borrowing history
$borrowing_query = "
    SELECT p.*, b.judul, b.penulis
    FROM peminjaman p
    JOIN buku b ON p.buku_id = b.id
    WHERE p.user_id = $member_id
    ORDER BY p.created_at DESC
    LIMIT 10
";
$borrowings = $conn->query($borrowing_query);

// Get stats
$stats_query = "
    SELECT 
        COUNT(CASE WHEN status = 'dipinjam' THEN 1 END) as active,
        COUNT(CASE WHEN status = 'dikembalikan' THEN 1 END) as returned,
        COUNT(*) as total
    FROM peminjaman 
    WHERE user_id = $member_id
";
$stats = $conn->query($stats_query)->fetch_assoc();

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="mb-3">
        <a href="members.php" class="btn btn-secondary">← Kembali</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body" style="text-align: center;">
                    <div style="width: 120px; height: 120px; margin: 0 auto 1.5rem; background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; font-weight: 700;">
                        <?= strtoupper(substr($member['nama'], 0, 1)) ?>
                    </div>
                    
                    <h3 style="margin-bottom: 0.5rem;"><?= $member['nama'] ?></h3>
                    <p style="color: var(--gray-600); margin-bottom: 1rem;">@<?= $member['username'] ?></p>
                    
                    <div style="background: var(--gray-100); padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1rem;">
                        <div style="font-size: 0.875rem; color: var(--gray-600); margin-bottom: 0.25rem;">
                            Nomor Anggota
                        </div>
                        <div style="font-size: 1.25rem; font-weight: 700; color: var(--primary);">
                            <?= $member['nomor_anggota'] ?>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 1rem;">
                        <strong>Status:</strong> <?= getStatusBadge($member['status']) ?>
                    </div>
                    
                    <div style="display: flex; gap: 0.5rem; margin-top: 1.5rem;">
                        <a href="member-edit.php?id=<?= $member_id ?>" class="btn btn-primary btn-block">Edit Anggota</a>
                        <form action="member-actions.php" method="POST" style="flex: 1;" onsubmit="return confirm('Yakin ingin menghapus anggota ini? Semua data terkait akan dihapus.')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $member_id ?>">
                            <button type="submit" class="btn btn-danger btn-block">Hapus Anggota</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="card mt-4">
                <div class="card-header">
                    <h3 style="margin: 0;">Statistik Peminjaman</h3>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 1rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span>Sedang Dipinjam</span>
                            <strong style="color: var(--primary);"><?= $stats['active'] ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <span>Sudah Dikembalikan</span>
                            <strong style="color: var(--success);"><?= $stats['returned'] ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 0.5rem; border-top: 2px solid var(--gray-200);">
                            <strong>Total Peminjaman</strong>
                            <strong><?= $stats['total'] ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h3 style="margin: 0;">Informasi Anggota</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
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
                                    Tanggal Lahir
                                </label>
                                <div><?= formatDate($member['tanggal_lahir']) ?></div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Jenis Kelamin
                                </label>
                                <div><?= $member['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></div>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Tanggal Daftar
                                </label>
                                <div><?= formatDate($member['tanggal_daftar']) ?></div>
                            </div>
                            
                            <div style="margin-bottom: 1rem;">
                                <label style="font-weight: 600; color: var(--gray-700); display: block; margin-bottom: 0.25rem;">
                                    Alamat
                                </label>
                                <div><?= nl2br($member['alamat']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Borrowing History -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0;">Riwayat Peminjaman</h3>
                </div>
                <div class="card-body">
                    <?php if ($borrowings->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Buku</th>
                                        <th>Tanggal Pinjam</th>
                                        <th>Tanggal Kembali</th>
                                        <th>Status</th>
                                        <th>Denda</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $borrowings->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $row['kode_peminjaman'] ?></td>
                                            <td>
                                                <strong><?= $row['judul'] ?></strong><br>
                                                <small style="color: var(--gray-600);"><?= $row['penulis'] ?></small>
                                            </td>
                                            <td><?= formatDate($row['tanggal_pinjam']) ?></td>
                                            <td><?= $row['tanggal_kembali'] ? formatDate($row['tanggal_kembali']) : '-' ?></td>
                                            <td><?= getStatusBadge($row['status']) ?></td>
                                            <td><?= $row['denda'] > 0 ? formatRupiah($row['denda']) : '-' ?></td>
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
    </div>
</div>

<?php include '../includes/footer.php'; ?>
