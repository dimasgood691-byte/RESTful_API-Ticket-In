<?php

declare(strict_types=1);

function jsonResponse(
    int $statusCode,
    bool $success,
    string $message,
    $data = null,
    $errors = null
): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');

    $payload = [
        'success' => $success,
        'message' => $message,
    ];

    if ($data !== null) {
        $payload['data'] = $data;
    }

    if ($errors !== null) {
        $payload['errors'] = $errors;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        jsonResponse(400, false, 'Format body JSON tidak valid');
    }

    return $decoded;
}
