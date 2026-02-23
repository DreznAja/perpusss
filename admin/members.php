<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Kelola Anggota';

// Get search parameter
$search = isset($_GET['search']) ? clean($_GET['search']) : '';

// Build query
$where = "1=1";
if ($search) {
    $where .= " AND (u.nama LIKE '%$search%' OR u.username LIKE '%$search%' OR a.nomor_anggota LIKE '%$search%' OR a.email LIKE '%$search%')";
}

$query = "
    SELECT u.id as user_id, u.nama, u.username, u.role, u.status as user_status,
           a.id as anggota_id, a.nomor_anggota, a.alamat, a.telepon, a.email, 
           a.tanggal_lahir, a.jenis_kelamin, a.tanggal_daftar, a.status, a.foto
    FROM users u
    LEFT JOIN anggota a ON u.id = a.user_id
    WHERE u.role = 'user' AND $where
    ORDER BY u.created_at DESC
";
$members = $conn->query($query);

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Kelola Anggota</h1>
        <p class="page-subtitle">Manajemen anggota perpustakaan</p>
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
                           placeholder="Cari nama, username, nomor anggota, atau email..." 
                           value="<?= $search ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-block">Cari</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Members Table -->
    <div class="card">
        <div class="card-body">
            <?php if ($members->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nomor Anggota</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Telepon</th>
                                <th>Tanggal Daftar</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($member = $members->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $member['nomor_anggota'] ?></td>
                                    <td><?= $member['nama'] ?></td>
                                    <td><?= $member['username'] ?></td>
                                    <td><?= $member['email'] ?></td>
                                    <td><?= $member['telepon'] ?></td>
                                    <td><?= formatDate($member['tanggal_daftar']) ?></td>
                                    <td><?= getStatusBadge($member['status']) ?></td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <a href="member-detail.php?id=<?= $member['user_id'] ?>" class="btn btn-sm btn-primary">Detail</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--gray-500); padding: 3rem;">
                    Tidak ada anggota yang ditemukan
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
