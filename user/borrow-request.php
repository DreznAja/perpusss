<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/books.php');
}

$user_id = $_SESSION['user_id'];
$buku_id = (int)$_POST['buku_id'];
$lama_pinjam = (int)$_POST['lama_pinjam'];

// Validate
if (!$buku_id || !$lama_pinjam) {
    setFlash('danger', 'Data tidak valid');
    redirect('user/books.php');
}

// Check current borrowing count
$check_query = "SELECT COUNT(*) as count FROM peminjaman WHERE user_id = $user_id AND status = 'dipinjam'";
$check_result = $conn->query($check_query)->fetch_assoc();

if ($check_result['count'] >= 3) {
    setFlash('danger', 'Anda sudah mencapai batas maksimal peminjaman (3 buku)');
    redirect('user/book-detail.php?id=' . $buku_id);
}

// Check book availability
$book_query = "SELECT * FROM buku WHERE id = $buku_id";
$book = $conn->query($book_query)->fetch_assoc();

if (!$book || $book['stok_tersedia'] <= 0) {
    setFlash('danger', 'Buku tidak tersedia');
    redirect('user/book-detail.php?id=' . $buku_id);
}

// Check if already borrowed
$check_borrowed = "SELECT id FROM peminjaman WHERE user_id = $user_id AND buku_id = $buku_id AND status IN ('dipinjam', 'pending')";
if ($conn->query($check_borrowed)->num_rows > 0) {
    setFlash('danger', 'Anda sudah meminjam buku ini');
    redirect('user/book-detail.php?id=' . $buku_id);
}

// Create borrowing request
$tanggal_pinjam = date('Y-m-d');
$tanggal_harus_kembali = date('Y-m-d', strtotime("+$lama_pinjam days"));

$stmt = $conn->prepare("INSERT INTO peminjaman (kode_peminjaman, user_id, buku_id, tanggal_pinjam, tanggal_harus_kembali, lama_pinjam, status) VALUES ('', ?, ?, ?, ?, ?, 'pending')");
$stmt->bind_param("iissi", $user_id, $buku_id, $tanggal_pinjam, $tanggal_harus_kembali, $lama_pinjam);

if ($stmt->execute()) {
    $kode_peminjaman = $conn->query("SELECT kode_peminjaman FROM peminjaman WHERE id = " . $stmt->insert_id)->fetch_assoc()['kode_peminjaman'];
    
    logActivity($user_id, 'Create Peminjaman Request', "Created peminjaman request: $kode_peminjaman");
    
    setFlash('success', 'Permintaan peminjaman berhasil diajukan. Menunggu persetujuan admin.');
    redirect('user/borrowing.php');
} else {
    setFlash('danger', 'Gagal mengajukan peminjaman');
    redirect('user/book-detail.php?id=' . $buku_id);
}
