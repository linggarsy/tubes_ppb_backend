<?php
require_once 'config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseError('Method tidak diizinkan', 405);
}

$data = getRequestBody();
validateRequired($data, ['user_id', 'fcm_token']);

$userId   = (int) $data['user_id'];
$fcmToken = trim($data['fcm_token']);

if ($userId <= 0) responseError('user_id tidak valid');
if (empty($fcmToken)) responseError('fcm_token tidak boleh kosong');

$conn = getConnection();

$stmt = $conn->prepare(
    'UPDATE users SET fcm_token = ? WHERE id = ?'
);
$stmt->bind_param('si', $fcmToken, $userId);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    responseError('Gagal menyimpan FCM token');
}

$stmt->close();
$conn->close();

responseSuccess([
    'user_id'   => $userId,
    'fcm_token' => substr($fcmToken, 0, 20) . '...',
], 'FCM token berhasil disimpan');