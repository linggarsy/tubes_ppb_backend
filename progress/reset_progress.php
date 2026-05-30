<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseError('Method tidak diizinkan', 405);
}

$data = getRequestBody();
validateRequired($data, ['user_id']);

$userId = (int) $data['user_id'];
if ($userId <= 0) responseError('user_id tidak valid');

$conn = getConnection();

$stmt = $conn->prepare('DELETE FROM progress WHERE user_id = ?');
$stmt->bind_param('i', $userId);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    responseError('Gagal mereset progress');
}

$stmt->close();
$conn->close();

responseSuccess([], 'Progress berhasil direset');