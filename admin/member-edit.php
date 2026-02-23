<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

$page_title = 'Edit Anggota';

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

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="mb-3">
        <a href="member-detail.php?id=<?= $member_id ?>" class="btn btn-secondary">← Kembali</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?>">
            <?= $flash['message'] ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3 style="margin: 0;">Edit Anggota</h3>
        </div>
        <div class="card-body">
            <form action="member-actions.php" method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= $member_id ?>">
                <input type="hidden" name="anggota_id" value="<?= $member['anggota_id'] ?>">
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Nama Lengkap <span style="color: var(--danger);">*</span></label>
                            <input type="text" class="form-control" name="nama" value="<?= $member['nama'] ?>" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Username <span style="color: var(--danger);">*</span></label>
                            <input type="text" class="form-control" name="username" value="<?= $member['username'] ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Email <span style="color: var(--danger);">*</span></label>
                            <input type="email" class="form-control" name="email" value="<?= $member['email'] ?>" required>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Telepon</label>
                            <input type="text" class="form-control" name="telepon" value="<?= $member['telepon'] ?>">
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" class="form-control" name="tanggal_lahir" value="<?= $member['tanggal_lahir'] ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Jenis Kelamin</label>
                            <select class="form-control" name="jenis_kelamin">
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="L" <?= $member['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="P" <?= $member['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea class="form-control" name="alamat" rows="3"><?= $member['alamat'] ?></textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Status Anggota <span style="color: var(--danger);">*</span></label>
                            <select class="form-control" name="status" required>
                                <option value="aktif" <?= $member['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $member['status'] === 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label class="form-label">Status User <span style="color: var(--danger);">*</span></label>
                            <select class="form-control" name="user_status" required>
                                <option value="aktif" <?= $member['user_status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                                <option value="nonaktif" <?= $member['user_status'] === 'nonaktif' ? 'selected' : '' ?>>Non-Aktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group mb-3">
                    <label class="form-label">Password Baru</label>
                    <input type="password" class="form-control" name="password" placeholder="Kosongkan jika tidak ingin mengubah password">
                    <small class="form-text">Kosongkan jika tidak ingin mengubah password</small>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                    <a href="member-detail.php?id=<?= $member_id ?>" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
