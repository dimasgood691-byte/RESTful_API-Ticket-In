<?php

declare(strict_types=1);

require_once __DIR__ . '/../../middleware/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validator.php';
require_once __DIR__ . '/../../helpers/auth.php';

// Endpoint login hanya menerima method POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    jsonResponse(405, false, 'Metode tidak diizinkan. Gunakan Method POST.');
}

$input = getJsonInput();

// Validasi field wajib
$errors = validateRequiredFields($input, [
    'email' => 'email',
    'password' => 'password',
]);

$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

if ($email !== '' && !isValidEmail($email)) {
    $errors['email'][] = 'Format email tidak valid.';
}

if (!empty($errors)) {
    jsonResponse(422, false, 'Validasi gagal', null, $errors);
}

try {
    $stmt = $db->prepare("
        SELECT id, name, email, phone, password_hash, created_at
        FROM users
        WHERE email = :email
        LIMIT 1
    ");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    // Pesan sengaja dibuat umum agar tidak membocorkan email mana yang terdaftar
    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        jsonResponse(401, false, 'Email atau password salah');
    }

    // Perbarui hash jika algoritma password default sudah berubah
    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $stmt = $db->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $stmt->execute([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => (int) $user['id'],
        ]);
    }

    $userId = (int) $user['id'];
    unset($user['password_hash']);
    $user['id'] = $userId;

    // Bersihkan token lama yang sudah kedaluwarsa milik user ini
    $stmt = $db->prepare('DELETE FROM user_tokens WHERE user_id = :user_id AND expires_at <= NOW()');
    $stmt->execute(['user_id' => $userId]);

    // Terbitkan Bearer token baru (berlaku 24 jam)
    $token = createUserToken($db, $userId, 24);

    jsonResponse(200, true, 'Login berhasil', [
        'user' => $user,
        'token' => $token['token'],
        'token_type' => $token['token_type'],
        'expires_at' => $token['expires_at'],
    ]);
} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    jsonResponse(500, false, 'Login gagal, silakan coba lagi');
}
