<?php
require_once 'config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    } else {
        redirect('user/dashboard.php');
    }
}

$flash = getFlash();

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = clean($_POST['nama']);
    $username = clean($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = clean($_POST['email']);
    $telepon = clean($_POST['telepon']);
    $alamat = clean($_POST['alamat']);
    $tanggal_lahir = clean($_POST['tanggal_lahir']);
    $jenis_kelamin = clean($_POST['jenis_kelamin']);
    
    // Validation
    if ($password !== $confirm_password) {
        setFlash('danger', 'Password dan konfirmasi password tidak cocok');
    } else {
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            setFlash('danger', 'Username sudah digunakan');
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            
            // Begin transaction
            $conn->begin_transaction();
            
            try {
                // Insert user
                $stmt = $conn->prepare("INSERT INTO users (nama, username, password, role, status) VALUES (?, ?, ?, 'user', 'aktif')");
                $stmt->bind_param("sss", $nama, $username, $hashed_password);
                $stmt->execute();
                $user_id = $conn->insert_id;
                
                // Insert anggota
                $tanggal_daftar = date('Y-m-d');
                $stmt = $conn->prepare("INSERT INTO anggota (user_id, nomor_anggota, alamat, telepon, email, tanggal_lahir, jenis_kelamin, tanggal_daftar, status) VALUES (?, '', ?, ?, ?, ?, ?, ?, 'aktif')");
                $stmt->bind_param("issssss", $user_id, $alamat, $telepon, $email, $tanggal_lahir, $jenis_kelamin, $tanggal_daftar);
                $stmt->execute();
                
                // Commit transaction
                $conn->commit();
                
                setFlash('success', 'Registrasi berhasil! Silakan login.');
                redirect('index.php');
            } catch (Exception $e) {
                $conn->rollback();
                setFlash('danger', 'Terjadi kesalahan saat registrasi');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - Perpustakaan Digital</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card card" style="max-width: 600px;">
            <div class="card-body">
                <div class="auth-header">
                    <div class="auth-logo">📚</div>
                    <h2 class="auth-title">Daftar Anggota Baru</h2>
                    <p class="auth-subtitle">Lengkapi form di bawah untuk mendaftar</p>
                </div>

                <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] ?>">
                        <?= $flash['message'] ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label class="form-label" for="nama">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" required>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="form-group">
                                <label class="form-label" for="username">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="form-group">
                                <label class="form-label" for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="form-group">
                                <label class="form-label" for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Konfirmasi Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="form-group">
                                <label class="form-label" for="telepon">Telepon</label>
                                <input type="tel" class="form-control" id="telepon" name="telepon" required>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="form-group">
                                <label class="form-label" for="tanggal_lahir">Tanggal Lahir</label>
                                <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" required>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-group">
                                <label class="form-label" for="jenis_kelamin">Jenis Kelamin</label>
                                <select class="form-control" id="jenis_kelamin" name="jenis_kelamin" required>
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-group">
                                <label class="form-label" for="alamat">Alamat</label>
                                <textarea class="form-control" id="alamat" name="alamat" rows="3" required></textarea>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        Daftar Sekarang
                    </button>
                </form>

                <div style="text-align: center; margin-top: 1.5rem;">
                    <p style="color: var(--gray-600);">
                        Sudah punya akun? 
                        <a href="index.php" style="font-weight: 600;">Login di sini</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
