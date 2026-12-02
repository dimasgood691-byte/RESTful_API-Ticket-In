<?php

declare(strict_types=1);

// Pastikan helper response dan auth sudah dimuat
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/auth.php';

/**
 * Memvalidasi token Bearer user yang sedang login.
 * Mengembalikan data array user jika valid, atau menghentikan request (HTTP 401) jika gagal.
 */
function verifyAuth(PDO $db): array
{
    // Memanggil fungsi pengecekan token yang sudah dibuat di helpers/auth.php
    return requireAuthUser($db);
}