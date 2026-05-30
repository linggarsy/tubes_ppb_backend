<?php
require_once '../config/database.php';
setHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responseError('Method tidak diizinkan', 405);
}

$userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
if ($userId <= 0) {
    responseError('user_id tidak valid');
}

$conn = getConnection();

$stmt = $conn->prepare(
    'SELECT u.id, u.email, u.nama, u.foto_url, u.provider,
            p.berat_badan, p.target_berat, p.tinggi_badan
     FROM users u
     LEFT JOIN profil p ON p.user_id = u.id
     WHERE u.id = ?'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    responseError('User tidak ditemukan', 404);
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

responseSuccess([
    'user_id'      => $user['id'],
    'email'        => $user['email'],
    'nama'         => $user['nama'],
    'foto_url'     => $user['foto_url'],
    'provider'     => $user['provider'],
    'berat_badan'  => (int) $user['berat_badan'],
    'target_berat' => (int) $user['target_berat'],
    'tinggi_badan' => (int) $user['tinggi_badan'],
]);