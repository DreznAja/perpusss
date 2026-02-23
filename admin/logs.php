<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Log Aktivitas';

// Get filter
$filter = isset($_GET['filter']) ? clean($_GET['filter']) : '';
$date = isset($_GET['date']) ? clean($_GET['date']) : '';

// Build query
$where = "1=1";
if ($filter) {
    $where .= " AND l.aktivitas LIKE '%$filter%'";
}
if ($date) {
    $where .= " AND DATE(l.created_at) = '$date'";
}

$query = "
    SELECT l.*, u.nama, u.username
    FROM log_aktivitas l
    LEFT JOIN users u ON l.user_id = u.id
    WHERE $where
    ORDER BY l.created_at DESC
    LIMIT 100
";
$logs = $conn->query($query);

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Log Aktivitas</h1>
        <p class="page-subtitle">Riwayat aktivitas sistem</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-5">
                    <input type="text" class="form-control" name="filter" 
                           placeholder="Cari aktivitas..." 
                           value="<?= $filter ?>">
                </div>
                <div class="col-md-5">
                    <input type="date" class="form-control" name="date" value="<?= $date ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-block">Filter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-body">
            <?php if ($logs->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Aktivitas</th>
                                <th>Deskripsi</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($log = $logs->fetch_assoc()): ?>
                                <tr>
                                    <td style="white-space: nowrap;">
                                        <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                                    </td>
                                    <td>
                                        <?php if ($log['nama']): ?>
                                            <?= $log['nama'] ?><br>
                                            <small style="color: var(--gray-600);">@<?= $log['username'] ?></small>
                                        <?php else: ?>
                                            <span style="color: var(--gray-500);">System</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge badge-primary"><?= $log['aktivitas'] ?></span></td>
                                    <td><?= $log['deskripsi'] ?></td>
                                    <td><small style="color: var(--gray-600);"><?= $log['ip_address'] ?></small></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: var(--gray-500); padding: 3rem;">
                    Tidak ada log aktivitas
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
