<?php
// Authentication Middleware

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

/**
 * Require login
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('danger', 'Silakan login terlebih dahulu');
        redirect('index.php');
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        setFlash('danger', 'Akses ditolak. Hanya admin yang dapat mengakses halaman ini.');
        redirect('user/dashboard.php');
    }
}

/**
 * Require user role
 */
function requireUser() {
    requireLogin();
    if (isAdmin()) {
        redirect('admin/dashboard.php');
    }
}
