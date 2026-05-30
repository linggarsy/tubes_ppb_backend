<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseError('Method tidak diizinkan', 405);
}

$data = getRequestBody();
validateRequired($data, ['user_id', 'berat']);

$userId = (int) $data['user_id'];
$berat  = (float) $data['berat'];

if ($userId <= 0) responseError('user_id tidak valid');
if ($berat <= 0) responseError('Berat tidak valid');

$conn = getConnection();

$stmt = $conn->prepare(
    'INSERT INTO riwayat_berat (user_id, berat) VALUES (?, ?)'
);
$stmt->bind_param('id', $userId, $berat);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    responseError('Gagal menyimpan berat badan');
}

$stmt->close();
$conn->close();

responseSuccess([
    'user_id' => $userId,
    'berat'   => $berat,
], 'Berat badan berhasil dicatat');