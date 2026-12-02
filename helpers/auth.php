<?php

declare(strict_types=1);

require_once __DIR__ . '/response.php';

function getBearerToken(): ?string
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';

    if ($authHeader === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $name => $value) {
                if (strtolower((string) $name) === 'authorization') {
                    $authHeader = (string) $value;
                    break;
                }
            }
        }
    }

    if ($authHeader === '') {
        return null;
    }

    if (preg_match('/^Bearer\s+([A-Za-z0-9\-\._~\+\/]+=*)$/i', trim($authHeader), $matches) === 1) {
        return $matches[1];
    }

    return null;
}

function generateAuthToken(): string
{
    return bin2hex(random_bytes(32));
}

function createUserToken(PDO $db, int $userId, int $ttlHours = 24): array
{
    $token = generateAuthToken();
    $expiresAt = date('Y-m-d H:i:s', time() + ($ttlHours * 3600));

    $stmt = $db->prepare("
        INSERT INTO user_tokens (user_id, token, expires_at)
        VALUES (:user_id, :token, :expires_at)
    ");
    $stmt->execute([
        'user_id' => $userId,
        'token' => $token,
        'expires_at' => $expiresAt,
    ]);

    return [
        'token' => $token,
        'token_type' => 'Bearer',
        'expires_at' => $expiresAt,
    ];
}

function requireAuthUser(PDO $db): array
{
    $token = getBearerToken();
    if ($token === null || $token === '') {
        jsonResponse(401, false, 'Token autentikasi tidak ditemukan');
    }

    $stmt = $db->prepare("
        SELECT u.id, u.name, u.email, u.phone, u.created_at, ut.expires_at
        FROM user_tokens ut
        INNER JOIN users u ON u.id = ut.user_id
        WHERE ut.token = :token
        LIMIT 1
    ");
    $stmt->execute(['token' => $token]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(401, false, 'Token tidak valid');
    }

    if (!empty($user['expires_at']) && strtotime((string) $user['expires_at']) <= time()) {
        jsonResponse(401, false, 'Token sudah kedaluwarsa, silakan login kembali');
    }

    unset($user['expires_at']);
    $user['id'] = (int) $user['id'];

    return $user;
}