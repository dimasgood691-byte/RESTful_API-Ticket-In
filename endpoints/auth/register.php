<?php

declare(strict_types=1);

require_once __DIR__ . '/../../middleware/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validator.php';
require_once __DIR__ . '/../../helpers/auth.php'; // <-- 1. Tambahkan require helper auth agar fungsi token bisa dipakai

// Endpoint registrasi hanya menerima method POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    jsonResponse(405, false, 'Metode tidak diizinkan. Gunakan Method POST.');
}

$input = getJsonInput();

// Validasi field wajib
$errors = validateRequiredFields($input, [
    'name' => 'nama',
    'email' => 'email',
    'password' => 'password',
]);

$name = trim((string) ($input['name'] ?? ''));
$email = strtolower(trim((string) ($input['email'] ?? '')));
$phone = trim((string) ($input['phone'] ?? ''));
$password = (string) ($input['password'] ?? '');

// Validasi tambahan
if ($name !== '' && mb_strlen($name) > 100) {
    $errors['name'][] = 'Nama maksimal 100 karakter.';
}

if ($email !== '' && !isValidEmail($email)) {
    $errors['email'][] = 'Format email tidak valid.';
}

if ($email !== '' && mb_strlen($email) > 150) {
    $errors['email'][] = 'Email maksimal 150 karakter.';
}

// Nomor telepon opsional, tetapi jika diisi harus valid
if ($phone !== '' && !isValidPhone($phone)) {
    $errors['phone'][] = 'Format nomor telepon tidak valid.';
}

if ($phone !== '' && mb_strlen($phone) > 20) {
    $errors['phone'][] = 'Nomor telepon maksimal 20 karakter.';
}

if ($password !== '' && mb_strlen($password) < 8) {
    $errors['password'][] = 'Password minimal 8 karakter.';
}

if (!empty($errors)) {
    jsonResponse(422, false, 'Validasi gagal', null, $errors);
}

try {
    // Cek apakah email sudah terdaftar
    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);

    if ($stmt->fetch()) {
        jsonResponse(409, false, 'Email sudah terdaftar', null, [
            'email' => ['Email sudah terdaftar.'],
        ]);
    }

    // Simpan user baru dengan password yang sudah di-hash
    $stmt = $db->prepare("
        INSERT INTO users (name, email, phone, password_hash)
        VALUES (:name, :email, :phone, :password_hash)
    ");
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone !== '' ? $phone : null,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);

    $userId = (int) $db->lastInsertId();

    // Ambil data user yang baru dibuat (tanpa password_hash)
    $stmt = $db->prepare("
        SELECT id, name, email, phone, created_at
        FROM users
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();

    if ($user) {
        $user['id'] = (int) $user['id'];
    }

    // <-- 2. Terbitkan token Bearer secara otomatis setelah registrasi berhasil
    $tokenData = createUserToken($db, $userId, 24);

    // <-- 3. Kembalikan data user beserta tokennya ke client
    jsonResponse(201, true, 'Registrasi berhasil', [
        'user' => $user,
        'token' => $tokenData['token'],
        'token_type' => $tokenData['token_type'],
        'expires_at' => $tokenData['expires_at'],
    ]);
} catch (PDOException $e) {
    error_log('Register error: ' . $e->getMessage());

    // Kode 23000 = pelanggaran constraint (misalnya email duplikat karena race condition)
    if ($e->getCode() === '23000') {
        jsonResponse(409, false, 'Email sudah terdaftar', null, [
            'email' => ['Email sudah terdaftar.'],
        ]);
    }

    jsonResponse(500, false, 'Registrasi gagal, silakan coba lagi');
}