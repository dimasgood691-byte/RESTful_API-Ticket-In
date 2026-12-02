<?php

declare(strict_types=1);

// Set tipe konten respons default menjadi JSON dengan encoding UTF-8
header('Content-Type: application/json; charset=UTF-8');

// Izinkan request dari origin manapun (bisa dibatasi ke domain/origin tertentu saat production)
header('Access-Control-Allow-Origin: *');

// Izinkan metode HTTP yang digunakan oleh aplikasi
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

// Izinkan header penting seperti Content-Type dan Authorization (untuk Bearer token)
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

// Jika browser/client mengirim preflight request OPTIONS, langsung hentikan dengan status 200 OK
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}