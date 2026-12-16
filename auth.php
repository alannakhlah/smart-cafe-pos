
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Memeriksa apakah pengguna sudah login.
 */
function requireLogin()
{
    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['username']) ||
        !isset($_SESSION['role'])
    ) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Membatasi halaman berdasarkan role.
 */
function requireRole($allowedRoles)
{
    requireLogin();

    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit("Akses ditolak. Kamu tidak memiliki izin membuka halaman ini.");
    }
}

/**
 * Mengambil informasi pengguna yang sedang login.
 */
function currentUser()
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    return [
        'user_id' => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Memeriksa apakah pengguna adalah admin.
 */
function isAdmin()
{
    return isset($_SESSION['role']) &&
           $_SESSION['role'] === 'admin';
}

/**
 * Memeriksa apakah pengguna adalah karyawan.
 */
function isEmployee()
{
    return isset($_SESSION['role']) &&
           $_SESSION['role'] === 'karyawan';
}
