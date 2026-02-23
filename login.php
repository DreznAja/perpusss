<?php
require_once 'config.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username']);
    $password = $_POST['password'];
    
    // Get user from database
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND status = 'aktif'");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];
            
            // Log activity
            logActivity($user['id'], 'Login', "User {$user['username']} logged in");
            
            // Redirect based on role
            if ($user['role'] === 'admin') {
                redirect('admin/dashboard.php');
            } else {
                redirect('user/dashboard.php');
            }
        } else {
            setFlash('danger', 'Username atau password salah');
            redirect('index.php');
        }
    } else {
        setFlash('danger', 'Username atau password salah');
        redirect('index.php');
    }
    
    $stmt->close();
} else {
    redirect('index.php');
}
