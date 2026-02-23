<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/borrowing.php');
}

$action = $_POST['action'];
$id = (int)$_POST['id'];
$user_id = $_SESSION['user_id'];

// APPROVE
if ($action === 'approve') {
    $peminjaman = $conn->query("SELECT * FROM peminjaman WHERE id = $id")->fetch_assoc();
    
    if ($peminjaman && $peminjaman['status'] === 'pending') {
        // Check book availability
        $book = $conn->query("SELECT * FROM buku WHERE id = {$peminjaman['buku_id']}")->fetch_assoc();
        
        if ($book && $book['stok_tersedia'] > 0) {
            // Update status to dipinjam
            $conn->query("UPDATE peminjaman SET status = 'dipinjam' WHERE id = $id");
            
            // Update book stock (trigger will handle this)
            $conn->query("UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id = {$peminjaman['buku_id']}");
            
            logActivity($user_id, 'Approve Peminjaman', "Approved peminjaman: {$peminjaman['kode_peminjaman']}");
            setFlash('success', 'Peminjaman berhasil disetujui');
        } else {
            setFlash('danger', 'Stok buku tidak tersedia');
        }
    } else {
        setFlash('danger', 'Peminjaman tidak valid');
    }
    
    redirect('admin/borrowing.php');
}

// REJECT
if ($action === 'reject') {
    $peminjaman = $conn->query("SELECT * FROM peminjaman WHERE id = $id")->fetch_assoc();
    
    if ($peminjaman && $peminjaman['status'] === 'pending') {
        $conn->query("UPDATE peminjaman SET status = 'ditolak' WHERE id = $id");
        
        logActivity($user_id, 'Reject Peminjaman', "Rejected peminjaman: {$peminjaman['kode_peminjaman']}");
        setFlash('success', 'Peminjaman berhasil ditolak');
    } else {
        setFlash('danger', 'Peminjaman tidak valid');
    }
    
    redirect('admin/borrowing.php');
}

// CONFIRM RETURN
if ($action === 'confirm_return') {
    $peminjaman = $conn->query("SELECT * FROM peminjaman WHERE id = $id")->fetch_assoc();
    
    if ($peminjaman && $peminjaman['status'] === 'menunggu_konfirmasi_pengembalian') {
        // Calculate fine
        $tanggal_kembali = date('Y-m-d');
        $days_late = daysDiff($tanggal_kembali, $peminjaman['tanggal_harus_kembali']);
        $denda = 0;
        
        if ($days_late > 0) {
            $denda = $days_late * 1000; // Rp 1000 per hari
        }
        
        // Update peminjaman
        $conn->query("UPDATE peminjaman SET status = 'dikembalikan', tanggal_kembali = '$tanggal_kembali', denda = $denda WHERE id = $id");
        
        // Update book stock (trigger will handle this)
        $conn->query("UPDATE buku SET stok_tersedia = stok_tersedia + 1 WHERE id = {$peminjaman['buku_id']}");
        
        logActivity($user_id, 'confirm_return', "Konfirmasi pengembalian buku ID: $id");
        setFlash('success', 'Pengembalian berhasil dikonfirmasi' . ($denda > 0 ? '. Denda: ' . formatRupiah($denda) : ''));
    } else {
        setFlash('danger', 'Peminjaman tidak valid');
    }
    
    redirect('admin/borrowing.php');
}

// REJECT RETURN
if ($action === 'reject_return') {
    $peminjaman = $conn->query("SELECT * FROM peminjaman WHERE id = $id")->fetch_assoc();
    
    if ($peminjaman && $peminjaman['status'] === 'menunggu_konfirmasi_pengembalian') {
        $conn->query("UPDATE peminjaman SET status = 'belum_dikembalikan' WHERE id = $id");
        
        logActivity($user_id, 'reject_return', "Tolak pengembalian buku ID: $id");
        setFlash('warning', 'Pengembalian ditolak. Status dikembalikan ke belum dikembalikan.');
    } else {
        setFlash('danger', 'Peminjaman tidak valid');
    }
    
    redirect('admin/borrowing.php');
}
