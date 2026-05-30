<?php
require_once 'database.php';
setHeaders();

$conn = getConnection();
responseSuccess([], 'Koneksi database berhasil!');