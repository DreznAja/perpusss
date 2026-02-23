<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/members.php');
}

$action = $_POST['action'];
$user_id = $_SESSION['user_id'];

// UPDATE
if ($action === 'update') {
    $id = (int)$_POST['id'];
    $anggota_id = (int)$_POST['anggota_id'];
    $nama = clean($_POST['nama']);
    $username = clean($_POST['username']);
    $email = clean($_POST['email']);
    $telepon = clean($_POST['telepon']);
    $tanggal_lahir = clean($_POST['tanggal_lahir']);
    $jenis_kelamin = clean($_POST['jenis_kelamin']);
    $alamat = clean($_POST['alamat']);
    $status = clean($_POST['status']);
    $user_status = clean($_POST['user_status']);
    $password = $_POST['password'];
    
    // Update users table
    if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET nama = ?, username = ?, password = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $nama, $username, $hashed_password, $user_status, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET nama = ?, username = ?, status = ? WHERE id = ?");
        $stmt->bind_param("sssi", $nama, $username, $user_status, $id);
    }
    
    if ($stmt->execute()) {
        // Update anggota table
        $stmt2 = $conn->prepare("UPDATE anggota SET email = ?, telepon = ?, tanggal_lahir = ?, jenis_kelamin = ?, alamat = ?, status = ? WHERE id = ?");
        $stmt2->bind_param("ssssssi", $email, $telepon, $tanggal_lahir, $jenis_kelamin, $alamat, $status, $anggota_id);
        
        if ($stmt2->execute()) {
            logActivity($user_id, 'Update Anggota', "Updated member: $nama");
            setFlash('success', 'Data anggota berhasil diupdate');
        } else {
            setFlash('danger', 'Gagal mengupdate data anggota');
        }
    } else {
        setFlash('danger', 'Gagal mengupdate data user');
    }
    
    redirect('admin/member-detail.php?id=' . $id);
}

// DELETE
if ($action === 'delete') {
    $id = (int)$_POST['id'];
    
    // Get member data
    $member = $conn->query("SELECT u.nama FROM users u WHERE u.id = $id")->fetch_assoc();
    
    if ($member) {
        // Delete anggota first (foreign key)
        $conn->query("DELETE FROM anggota WHERE user_id = $id");
        
        // Delete user
        $conn->query("DELETE FROM users WHERE id = $id");
        
        logActivity($user_id, 'Delete Anggota', "Deleted member: {$member['nama']}");
        setFlash('success', 'Anggota berhasil dihapus');
    } else {
        setFlash('danger', 'Anggota tidak ditemukan');
    }
    
    redirect('admin/members.php');
}
?>
