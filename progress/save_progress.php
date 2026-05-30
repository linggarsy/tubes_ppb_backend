<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseError('Method tidak diizinkan', 405);
}

$data = getRequestBody();
validateRequired($data, ['user_id', 'hari']);

$userId = (int) $data['user_id'];
$hari   = trim($data['hari']);

if ($userId <= 0) responseError('user_id tidak valid');

$conn = getConnection();

// Insert, abaikan jika sudah ada (UNIQUE KEY)
$stmt = $conn->prepare(
    'INSERT IGNORE INTO progress (user_id, hari) VALUES (?, ?)'
);
$stmt->bind_param('is', $userId, $hari);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    responseError('Gagal menyimpan progress');
}

$stmt->close();
$conn->close();

responseSuccess(['user_id' => $userId, 'hari' => $hari], 'Progress berhasil disimpan');