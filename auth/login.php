<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseError('Method tidak diizinkan', 405);
}

$data = getRequestBody();
validateRequired($data, ['email', 'password']);

$email    = trim($data['email']);
$password = $data['password'];

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responseError('Format email tidak valid');
}

$conn = getConnection();

// Cari user berdasarkan email
$stmt = $conn->prepare(
    'SELECT u.id, u.email, u.password, u.nama, u.provider,
            p.berat_badan, p.target_berat, p.tinggi_badan
     FROM users u
     LEFT JOIN profil p ON p.user_id = u.id
     WHERE u.email = ?'
);
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    responseError('Email tidak terdaftar');
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Cek apakah akun ini dari Google
if ($user['provider'] === 'google') {
    responseError('Akun ini terdaftar via Google, gunakan Sign In with Google');
}

// Verifikasi password
if (!password_verify($password, $user['password'])) {
    responseError('Password salah');
}

// Hapus password dari response
unset($user['password']);

// Cek apakah sudah isi data profil
$hasFilledData = $user['berat_badan'] > 0;

responseSuccess([
    'user_id'        => $user['id'],
    'email'          => $user['email'],
    'nama'           => $user['nama'],
    'provider'       => $user['provider'],
    'berat_badan'    => (int) $user['berat_badan'],
    'target_berat'   => (int) $user['target_berat'],
    'tinggi_badan'   => (int) $user['tinggi_badan'],
    'has_filled_data' => $hasFilledData,
], 'Login berhasil');