<?php
session_start();

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'pos_kasir';

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Fungsi untuk redirect ke halaman login jika belum login
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Fungsi untuk redirect ke dashboard jika sudah login
function redirectIfLoggedIn() {
    if (isset($_SESSION['user_id'])) {
        // Redirect berdasarkan role
        if ($_SESSION['role'] === 'admin') {
            header("Location: manajemen_user.php");
        } else {
            header("Location: index.php");
        }
        exit();
    }
}

// Fungsi untuk check role admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Fungsi untuk check role petugas
function isPetugas() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'petugas';
}

// Fungsi untuk redirect berdasarkan role
function redirectBasedOnRole() {
    if (isset($_SESSION['user_id'])) {
        if ($_SESSION['role'] === 'admin') {
            header("Location: manajemen_user.php");
        } else {
            header("Location: index.php");
        }
        exit();
    }
}
?>