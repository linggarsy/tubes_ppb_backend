<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseError('Method tidak diizinkan', 405);
}

$data = getRequestBody();
validateRequired($data, ['user_id', 'nama', 'berat_badan', 'target_berat', 'tinggi_badan']);

$userId      = (int) $data['user_id'];
$nama        = trim($data['nama']);
$beratBadan  = (int) $data['berat_badan'];
$targetBerat = (int) $data['target_berat'];
$tinggiBadan = (int) $data['tinggi_badan'];

if ($userId <= 0) responseError('user_id tidak valid');
if ($beratBadan <= 0) responseError('Berat badan tidak valid');
if ($tinggiBadan <= 0) responseError('Tinggi badan tidak valid');

$conn = getConnection();

// Update nama di tabel users
$stmt = $conn->prepare('UPDATE users SET nama = ? WHERE id = ?');
$stmt->bind_param('si', $nama, $userId);
$stmt->execute();
$stmt->close();

// Cek apakah profil sudah ada
$stmt = $conn->prepare('SELECT id FROM profil WHERE user_id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Update profil
    $stmt->close();
    $stmt = $conn->prepare(
        'UPDATE profil SET nama = ?, berat_badan = ?, target_berat = ?, tinggi_badan = ?
         WHERE user_id = ?'
    );
    $stmt->bind_param('siiii', $nama, $beratBadan, $targetBerat, $tinggiBadan, $userId);
} else {
    // Insert profil baru
    $stmt->close();
    $stmt = $conn->prepare(
        'INSERT INTO profil (user_id, nama, berat_badan, target_berat, tinggi_badan)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('isiii', $userId, $nama, $beratBadan, $targetBerat, $tinggiBadan);
}

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    responseError('Gagal menyimpan profil');
}

$stmt->close();
$conn->close();

responseSuccess([
    'user_id'      => $userId,
    'nama'         => $nama,
    'berat_badan'  => $beratBadan,
    'target_berat' => $targetBerat,
    'tinggi_badan' => $tinggiBadan,
], 'Profil berhasil diperbarui');