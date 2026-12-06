<?php 

declare(strict_types=1);

require_once __DIR__ . '/../../middleware/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validator.php';

//endpoint detail event hanya menerima method GET
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    jsonResponse(405, false, 'Method tidak diizinkan, Gunakan Method GET.');
}

$eventId = $_GET['id'] ?? null;
if (!isPositiveInt($eventId)) {
    jsonResponse(400, false, 'Parameter id event tidak valid.');
}
$eventId = (int) trim((string) $eventId);

try {
    $stmtEvent = $db->prepare("SELECT id, organizer_id, title, venue_name, city, start_at, end_at, status
        FROM events
        WHERE id = :id
        LIMIT 1
    ");
    $stmtEvent->execute(['id' => $eventId]);
    $event = $stmtEvent->fetch();

    if (!$event) {
        jsonResponse(404, false, 'Event tidak ditemukan');
    }

    $event['id'] = (int) $event['id'];
    $event['organizer_id'] = (int) $event['organizer_id'];

    //ambil daftar kategori tiket yang terkait dengan event ini
    $stmtTickets = $db->prepare("
    SELECT id, event_id, name, price, total_quota, available_quota, max_per_order
        FROM ticket_types
        WHERE event_id = :event_id
    ");
    $stmtTickets->execute(['event_id' => $eventId]);
    $tickets = $stmtTickets->fetchAll();

    //format tipe data numerik agar sesuai dengan format JSON yang bersih
    foreach ($tickets as &$ticket) {
        $ticket['id'] = (int) $ticket['id'];
        $ticket['event_id'] = (int) $ticket['event_id'];
        $ticket['price'] = (float) $ticket['price'];
        $ticket['total_quota'] = (int) $ticket['total_quota'];
        $ticket['available_quota'] = (int) $ticket['available_quota'];
        $ticket['max_per_order'] = (int) $ticket['max_per_order'];
    }
    unset($ticket);

    //gabungkan  data event dengan daftar tiketnya
    $event['tickets'] = $tickets;

    jsonResponse(200, true, 'Detail event berhasil diambil', $event);
} catch (PDOException $e) {
    error_log('Event show error: ' . $e->getMessage());
    jsonResponse(500, false, 'Gagal memuat detail event, silahkan coba lagi nanti.');
}