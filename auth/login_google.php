<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseError('Method tidak diizinkan', 405);
}

$data = getRequestBody();
validateRequired($data, ['email', 'nama']);

$email   = trim($data['email']);
$nama    = trim($data['nama']);
$fotoUrl = trim($data['foto_url'] ?? '');

$conn = getConnection();

// Cek apakah email sudah terdaftar
$stmt = $conn->prepare(
    'SELECT u.id, u.email, u.nama, u.provider,
            p.berat_badan, p.target_berat, p.tinggi_badan
     FROM users u
     LEFT JOIN profil p ON p.user_id = u.id
     WHERE u.email = ?'
);
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // User sudah ada, langsung login
    $user = $result->fetch_assoc();
    $stmt->close();
    $conn->close();

    $hasFilledData = isset($user['berat_badan']) && $user['berat_badan'] > 0;

    responseSuccess([
        'user_id'         => (int) $user['id'],
        'email'           => $user['email'],
        'nama'            => $user['nama'],
        'provider'        => $user['provider'],
        'berat_badan'     => (int) $user['berat_badan'],
        'target_berat'    => (int) $user['target_berat'],
        'tinggi_badan'    => (int) $user['tinggi_badan'],
        'has_filled_data' => $hasFilledData,
    ], 'Login Google berhasil');
}

$stmt->close();

// User belum ada, daftarkan dulu
$stmt = $conn->prepare(
    'INSERT INTO users (email, password, nama, foto_url, provider)
     VALUES (?, ?, ?, ?, ?)'
);
$password = password_hash(uniqid(), PASSWORD_BCRYPT);
$provider = 'google';
$stmt->bind_param('sssss', $email, $password, $nama, $fotoUrl, $provider);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    responseError('Gagal mendaftarkan akun Google');
}

$userId = $stmt->insert_id;
$stmt->close();

// Buat profil kosong
$stmt = $conn->prepare(
    'INSERT INTO profil (user_id, nama) VALUES (?, ?)'
);
$stmt->bind_param('is', $userId, $nama);
$stmt->execute();
$stmt->close();
$conn->close();

responseSuccess([
    'user_id'         => $userId,
    'email'           => $email,
    'nama'            => $nama,
    'provider'        => 'google',
    'berat_badan'     => 0,
    'target_berat'    => 0,
    'tinggi_badan'    => 0,
    'has_filled_data' => false,
], 'Registrasi Google berhasil');