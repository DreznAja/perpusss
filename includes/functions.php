<?php
// Utility Functions

/**
 * Sanitize input data
 */
function clean($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Redirect to a page
 */
function redirect($page) {
    header("Location: " . BASE_URL . $page);
    exit();
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format date to Indonesian format
 */
function formatDate($date) {
    if (!$date) return '-';
    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $timestamp = strtotime($date);
    $day = date('d', $timestamp);
    $month = $months[(int)date('m', $timestamp)];
    $year = date('Y', $timestamp);
    return "$day $month $year";
}

/**
 * Format currency to Rupiah
 */
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Get status badge HTML
 */
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'dipinjam' => '<span class="badge badge-primary">Dipinjam</span>',
        'dikembalikan' => '<span class="badge badge-success">Dikembalikan</span>',
        'ditolak' => '<span class="badge badge-danger">Ditolak</span>',
        'menunggu_konfirmasi_pengembalian' => '<span class="badge badge-info">Menunggu Konfirmasi</span>',
        'belum_dikembalikan' => '<span class="badge badge-danger">Belum Dikembalikan</span>',
        'aktif' => '<span class="badge badge-success">Aktif</span>',
        'nonaktif' => '<span class="badge badge-secondary">Non-Aktif</span>',
        'tersedia' => '<span class="badge badge-success">Tersedia</span>',
        'habis' => '<span class="badge badge-danger">Habis</span>',
        'rusak' => '<span class="badge badge-warning">Rusak</span>'
    ];
    return $badges[$status] ?? '<span class="badge badge-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Calculate days difference
 */
function daysDiff($date1, $date2 = null) {
    if (!$date2) $date2 = date('Y-m-d');
    $diff = strtotime($date1) - strtotime($date2);
    return floor($diff / (60 * 60 * 24));
}

/**
 * Log activity
 */
function logActivity($user_id, $aktivitas, $deskripsi = null) {
    global $conn;
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO log_aktivitas (user_id, aktivitas, deskripsi, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $aktivitas, $deskripsi, $ip);
    $stmt->execute();
    $stmt->close();
}

/**
 * Upload file
 */
function uploadFile($file, $folder = 'buku') {
    $target_dir = UPLOAD_PATH . $folder . '/';
    
    // Create directory if not exists
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($file_extension, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Format file tidak didukung'];
    }
    
    if ($file['size'] > 2000000) { // 2MB
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 2MB)'];
    }
    
    $new_filename = $folder . '-' . time() . '-' . rand(100000000, 999999999) . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => 'uploads/' . $folder . '/' . $new_filename];
    }
    
    return ['success' => false, 'message' => 'Gagal upload file'];
}

/**
 * Delete file
 */
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        unlink($filepath);
    }
}

/**
 * Paginate query
 */
function paginate($query, $page = 1, $per_page = 10) {
    global $conn;
    
    // Get total records
    $result = $conn->query($query);
    $total_records = $result->num_rows;
    $total_pages = ceil($total_records / $per_page);
    
    // Calculate offset
    $offset = ($page - 1) * $per_page;
    
    // Add limit to query
    $query .= " LIMIT $offset, $per_page";
    
    return [
        'query' => $query,
        'total_records' => $total_records,
        'total_pages' => $total_pages,
        'current_page' => $page,
        'per_page' => $per_page
    ];
}
