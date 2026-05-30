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
$nama     = trim($data['nama'] ?? '');

// Validasi format email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responseError('Format email tidak valid');
}

// Validasi panjang password
if (strlen($password) < 6) {
    responseError('Password minimal 6 karakter');
}

$conn = getConnection();

// Cek email sudah terdaftar
$stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $conn->close();
    responseError('Email sudah terdaftar');
}
$stmt->close();

// Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// Simpan user baru
$stmt = $conn->prepare(
    'INSERT INTO users (email, password, nama, provider) VALUES (?, ?, ?, ?)'
);
$provider = 'email';
$stmt->bind_param('ssss', $email, $hashedPassword, $nama, $provider);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    responseError('Registrasi gagal, coba lagi');
}

$userId = $stmt->insert_id;
$stmt->close();

// Buat profil kosong untuk user baru
$stmt = $conn->prepare(
    'INSERT INTO profil (user_id, nama) VALUES (?, ?)'
);
$stmt->bind_param('is', $userId, $nama);
$stmt->execute();
$stmt->close();
$conn->close();

responseSuccess([
    'user_id' => $userId,
    'email'   => $email,
    'nama'    => $nama,
], 'Registrasi berhasil');