<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
$roomId = (int) ($_GET['room_id'] ?? 0);
$in = (string) ($_GET['check_in'] ?? '');
$out = (string) ($_GET['check_out'] ?? '');
if (!$roomId || !valid_date($in) || !valid_date($out) || $in < villa_today() || $out <= $in) {
    http_response_code(422);
    echo json_encode(['ok' => false]);
    exit();
}
$s = db()->prepare('SELECT
    price_per_night
FROM
    rooms
WHERE
    room_id = ?
    AND active = 1');
$s->execute([$roomId]);
$price = $s->fetchColumn();
if ($price === false) {
    http_response_code(404);
    echo json_encode(['ok' => false]);
    exit();
}
echo json_encode(['ok' => true] + booking_quote(db(), (float) $price, $in, $out));
?>
