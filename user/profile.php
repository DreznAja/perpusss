<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireUser();

$page_title = 'Profil Saya';
$user_id = $_SESSION['user_id'];

// Get member data
$query = "
    SELECT u.*, a.*
    FROM users u
    LEFT JOIN anggota a ON u.id = a.user_id
    WHERE u.id = $user_id
";
$result = $conn->query($query);
$data = $result->fetch_assoc();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = clean($_POST['nama']);
    $email = clean($_POST['email']);
    $telepon = clean($_POST['telepon']);
    $alamat = clean($_POST['alamat']);
    $tanggal_lahir = clean($_POST['tanggal_lahir']);
    $jenis_kelamin = clean($_POST['jenis_kelamin']);
    
    $conn->begin_transaction();
    
    try {
        // Update users table
        $stmt = $conn->prepare("UPDATE users SET nama = ? WHERE id = ?");
        $stmt->bind_param("si", $nama, $user_id);
        $stmt->execute();
        
        // Update anggota table
        $stmt = $conn->prepare("UPDATE anggota SET email = ?, telepon = ?, alamat = ?, tanggal_lahir = ?, jenis_kelamin = ? WHERE user_id = ?");
        $stmt->bind_param("sssssi", $email, $telepon, $alamat, $tanggal_lahir, $jenis_kelamin, $user_id);
        $stmt->execute();
        
        $conn->commit();
        
        $_SESSION['nama'] = $nama;
        
        setFlash('success', 'Profil berhasil diperbarui');
        redirect('user/profile.php');
    } catch (Exception $e) {
        $conn->rollback();
        setFlash('danger', 'Gagal memperbarui profil');
    }
}

$flash = getFlash();

include '../includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="page-title">Profil Saya</h1>
        <p class="page-subtitle">Kelola informasi profil Anda</p>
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
                        <?= strtoupper(substr($data['nama'], 0, 1)) ?>
                    </div>
                    
                    <h3 style="margin-bottom: 0.5rem;"><?= $data['nama'] ?></h3>
                    <p style="color: var(--gray-600); margin-bottom: 1rem;">@<?= $data['username'] ?></p>
                    
                    <div style="background: var(--gray-100); padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1rem;">
                        <div style="font-size: 0.875rem; color: var(--gray-600); margin-bottom: 0.25rem;">
                            Nomor Anggota
                        </div>
                        <div style="font-size: 1.25rem; font-weight: 700; color: var(--primary);">
                            <?= $data['nomor_anggota'] ?>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 0.5rem;">
                        <strong>Status:</strong> <?= getStatusBadge($data['status']) ?>
                    </div>
                    
                    <div style="font-size: 0.875rem; color: var(--gray-600);">
                        Terdaftar sejak <?= formatDate($data['tanggal_daftar']) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0;">Edit Profil</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="nama">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama" name="nama" 
                                           value="<?= $data['nama'] ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="username">Username</label>
                                    <input type="text" class="form-control" id="username" 
                                           value="<?= $data['username'] ?>" disabled>
                                    <small class="form-text">Username tidak dapat diubah</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="email">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= $data['email'] ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="telepon">Telepon</label>
                                    <input type="tel" class="form-control" id="telepon" name="telepon" 
                                           value="<?= $data['telepon'] ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="tanggal_lahir">Tanggal Lahir</label>
                                    <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" 
                                           value="<?= $data['tanggal_lahir'] ?>" required>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="jenis_kelamin">Jenis Kelamin</label>
                                    <select class="form-control" id="jenis_kelamin" name="jenis_kelamin" required>
                                        <option value="L" <?= $data['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                        <option value="P" <?= $data['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="form-label" for="alamat">Alamat</label>
                                    <textarea class="form-control" id="alamat" name="alamat" rows="3" required><?= $data['alamat'] ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                            <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
