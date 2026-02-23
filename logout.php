<?php
require_once 'config.php';
require_once 'includes/functions.php';

// Destroy session
session_destroy();

setFlash('success', 'Anda telah berhasil logout');
redirect('index.php');
