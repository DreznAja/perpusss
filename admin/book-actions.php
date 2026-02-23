<?php
require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/books.php');
}

$action = $_POST['action'];
$user_id = $_SESSION['user_id'];

// CREATE
if ($action === 'create') {
    $judul = clean($_POST['judul']);
    $penulis = clean($_POST['penulis']);
    $penerbit = clean($_POST['penerbit']);
    $tahun_terbit = clean($_POST['tahun_terbit']);
    $kategori = clean($_POST['kategori']);
    $jumlah_halaman = (int)$_POST['jumlah_halaman'];
    $bahasa = clean($_POST['bahasa']);
    $deskripsi = clean($_POST['deskripsi']);
    $stok_total = (int)$_POST['stok_total'];
    
    // Handle file upload
    $cover_image = null;
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $upload_result = uploadFile($_FILES['cover_image'], 'buku');
        if ($upload_result['success']) {
            $cover_image = $upload_result['filename'];
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO buku (kode_buku, judul, penulis, penerbit, tahun_terbit, kategori, jumlah_halaman, bahasa, deskripsi, stok_total, stok_tersedia, cover_image, status) VALUES ('', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'tersedia')");
    $stmt->bind_param("ssssisissss", $judul, $penulis, $penerbit, $tahun_terbit, $kategori, $jumlah_halaman, $bahasa, $deskripsi, $stok_total, $stok_total, $cover_image);
    
    if ($stmt->execute()) {
        logActivity($user_id, 'Create Buku', "Created buku: $judul");
        setFlash('success', 'Buku berhasil ditambahkan');
    } else {
        setFlash('danger', 'Gagal menambahkan buku');
    }
    
    redirect('admin/books.php');
}

// UPDATE
if ($action === 'update') {
    $id = (int)$_POST['id'];
    $judul = clean($_POST['judul']);
    $penulis = clean($_POST['penulis']);
    $penerbit = clean($_POST['penerbit']);
    $tahun_terbit = clean($_POST['tahun_terbit']);
    $kategori = clean($_POST['kategori']);
    $jumlah_halaman = (int)$_POST['jumlah_halaman'];
    $bahasa = clean($_POST['bahasa']);
    $deskripsi = clean($_POST['deskripsi']);
    $stok_total = (int)$_POST['stok_total'];
    
    // Get current book data
    $current = $conn->query("SELECT * FROM buku WHERE id = $id")->fetch_assoc();
    $cover_image = $current['cover_image'];
    
    // Handle file upload
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === 0) {
        $upload_result = uploadFile($_FILES['cover_image'], 'buku');
        if ($upload_result['success']) {
            // Delete old cover
            if ($cover_image) {
                deleteFile($cover_image);
            }
            $cover_image = $upload_result['filename'];
        }
    }
    
    // Calculate new stok_tersedia
    $borrowed = $current['stok_total'] - $current['stok_tersedia'];
    $stok_tersedia = $stok_total - $borrowed;
    
    $stmt = $conn->prepare("UPDATE buku SET judul = ?, penulis = ?, penerbit = ?, tahun_terbit = ?, kategori = ?, jumlah_halaman = ?, bahasa = ?, deskripsi = ?, stok_total = ?, stok_tersedia = ?, cover_image = ? WHERE id = ?");
    $stmt->bind_param("sssssissiisi", $judul, $penulis, $penerbit, $tahun_terbit, $kategori, $jumlah_halaman, $bahasa, $deskripsi, $stok_total, $stok_tersedia, $cover_image, $id);
    
    if ($stmt->execute()) {
        logActivity($user_id, 'Update Buku', "Updated buku ID: $id");
        setFlash('success', 'Buku berhasil diupdate');
    } else {
        setFlash('danger', 'Gagal mengupdate buku');
    }
    
    redirect('admin/books.php');
}

// DELETE
if ($action === 'delete') {
    $id = (int)$_POST['id'];
    
    // Get book data
    $book = $conn->query("SELECT * FROM buku WHERE id = $id")->fetch_assoc();
    
    if ($book) {
        // Delete cover image
        if ($book['cover_image']) {
            deleteFile($book['cover_image']);
        }
        
        // Delete book
        $conn->query("DELETE FROM buku WHERE id = $id");
        
        logActivity($user_id, 'Delete Buku', "Deleted buku: {$book['judul']}");
        setFlash('success', 'Buku berhasil dihapus');
    } else {
        setFlash('danger', 'Buku tidak ditemukan');
    }
    
    redirect('admin/books.php');
}
