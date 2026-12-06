<?php

declare(strict_types=1);

//muat midleware cors, konfigurasi database, dan helper response
require_once __DIR__ . '/../../middleware/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';

//endpoint daftar events haanya menerima method GET
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    jsonResponse(405, false, 'Methode tidak diizinkan. Gunakan Method GET.');
}

try {
    //ambil daftar events beserta harga mulai dari (starting_price) dan total kuota tersedia
    $stmt = $db->prepare("
    SELECT 
            e.id, 
            e.title, 
            e.venue_name, 
            e.city, 
            e.start_at, 
            e.end_at, 
            e.status,
            MIN(t.price) AS starting_price,
            COALESCE(SUM(t.available_quota), 0) AS total_available_quota
        FROM events e
        LEFT JOIN ticket_types t ON t.event_id = e.id
        WHERE e.status = 'published' OR e.status IS NULL
        GROUP BY e.id
        ORDER BY e.start_at ASC
    ");

    $events = $stmt->fetchAll();

    //ubah tipe data numerik agar sesuai dengan format JSON yang bersih
    foreach ($events as &$event) {
        $event['id'] = (int) $event['id'];
        $event['starting_price'] = $event['starting_price'] !== null ? (float) $event['starting_price'] : null;
        $event['total_available_quota'] = (int) $event['total_available_quota'];
    }
    unset($event); //hapus referensi variabel untuk mencegah efek samping

    jsonResponse(200,true, 'Daftar events berhasil diambil', $events);
} catch (PDOException $e) {
    error_log('Events index error :' . $e->getMessage());
    jsonResponse(500, false, 'Gagal memuat daftar event, silahkan coba lagi nanti.'); 
}