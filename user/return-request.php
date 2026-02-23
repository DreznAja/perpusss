<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('user/borrowing.php');
}

$user_id = $_SESSION['user_id'];
$peminjaman_id = (int)$_POST['peminjaman_id'];

// Validate ownership
$check_query = "SELECT * FROM peminjaman WHERE id = $peminjaman_id AND user_id = $user_id AND status = 'dipinjam'";
$result = $conn->query($check_query);

if ($result->num_rows === 0) {
    setFlash('danger', 'Peminjaman tidak valid');
    redirect('user/borrowing.php');
}

// Update status to waiting for confirmation
$update_query = "UPDATE peminjaman SET status = 'menunggu_konfirmasi_pengembalian' WHERE id = $peminjaman_id";

if ($conn->query($update_query)) {
    logActivity($user_id, 'request_return', "Request pengembalian buku ID: $peminjaman_id");
    setFlash('success', 'Permintaan pengembalian berhasil diajukan. Menunggu konfirmasi admin.');
} else {
    setFlash('danger', 'Gagal mengajukan pengembalian');
}

redirect('user/borrowing.php');
