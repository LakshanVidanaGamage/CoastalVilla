<?php
declare(strict_types=1);
// Reject malformed scalar form/query fields before any casts or database access.
foreach ([$_GET, $_POST] as $input) {
    foreach ($input as $key => $value) {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
            http_response_code(400);
            exit('Invalid request input.');
        }
        if (in_array($key, ['id', 'room_id', 'booking_id'], true) &&
            (!preg_match('/\A[0-9]{1,10}\z/', $value) || (float) $value > 4294967295)) {
            http_response_code(400);
            exit('Invalid record identifier.');
        }
    }
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'
    ]);
    session_start();
}
if (isset($_SESSION['user']) &&
    (time() - ($_SESSION['last_activity'] ?? 0) > 1800 ||
     time() - ($_SESSION['authenticated_at'] ?? 0) > 43200)) {
    $_SESSION = [];
    session_regenerate_id(true);
}
if (isset($_SESSION['user'])) {
    $_SESSION['last_activity'] = time();
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store');
set_exception_handler(static function (Throwable $exception): void {
    error_log('Serene Shores request failed: ' . get_class($exception));
    http_response_code(500);
    exit('The request could not be completed. Please try again later.');
});
require_once __DIR__ . '/../config/database.php';

function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $amount): string {
    return 'LKR ' . number_format((float) $amount, 2);
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit();
}

function current_user(): ?array {
    static $checked = false;
    if (!$checked && isset($_SESSION['user'])) {
        // Recheck roles and deleted accounts on each request, rather than trusting an old login.
        $s = db()->prepare('SELECT user_id, name, email, role FROM users WHERE user_id = ?');
        $s->execute([$_SESSION['user']['user_id']]);
        $user = $s->fetch();
        if (!$user) {
            unset($_SESSION['user']);
        } else {
            $_SESSION['user'] = $user;
        }
    }
    $checked = true;
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!current_user()) {
        flash('error', 'Please sign in to continue.');
        redirect('login.php');
    }
}

function require_admin(): void {
    if (!current_user() || current_user()['role'] !== 'admin') {
        flash('error', 'Administrator access is required.');
        redirect('../login.php');
    }
}

function flash(string $key, ?string $message = null): ?string {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_check(): void {
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(400);
        exit('Invalid form token. Please go back and try again.');
    }
}

function valid_date(string $date): bool {
    if (!preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $date)) {
        return false;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function villa_today(): string {
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
}

function valid_guest_count(mixed $value, int $min, int $max): ?int {
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $raw = (string) $value;
    if ($raw === '' || !preg_match('/\A[0-9]+\z/', $raw)) {
        return null;
    }
    $count = (int) $raw;
    return $count >= $min && $count <= $max ? $count : null;
}

function valid_person_name(string $name): bool {
    $length = mb_strlen($name, 'UTF-8');
    return $length >= 2 &&
        $length <= 120 &&
        preg_match(
            "/\A[A-Za-z\x{0D80}-\x{0DFF}]+(?:[ '\x{2019}-]+[A-Za-z\x{0D80}-\x{0DFF}]+)*\z/u",
            $name
        ) === 1;
}

function valid_contact_number(string $phone): bool {
    if (strlen($phone) > 30 || !preg_match('/\A\+?[0-9() -]+\z/', $phone)) {
        return false;
    }
    $digits = preg_match_all('/[0-9]/', $phone);
    return $digits >= 7 && $digits <= 15;
}

function nights_between(string $in, string $out): int {
    return max(0, (int) (new DateTime($in))->diff(new DateTime($out))->days);
}

function booking_conflict(
    PDO $pdo,
    int $roomId,
    string $in,
    string $out,
    ?int $exceptId = null
): bool {
    $sql = "SELECT
    COUNT(*)
FROM
    bookings
WHERE
    room_id = ?
    AND booking_status = 'Confirmed'
    AND check_in < ?
    AND check_out > ?";
    $args = [$roomId, $out, $in];
    if ($exceptId !== null) {
        $sql .= ' AND booking_id <> ?';
        $args[] = $exceptId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($args);
    return (int) $stmt->fetchColumn() > 0;
}

function applicable_discount(PDO $pdo, string $in, string $out): array {
    $stmt = $pdo->prepare('SELECT
    *
FROM
    seasonal_discounts
WHERE
    active = 1
    AND start_date <= ?
    AND end_date >= ?
ORDER BY
    percentage DESC
LIMIT
    1');
    $stmt->execute([$in, $out]);
    return $stmt->fetch() ?: [
            'percentage' => 0,
            'discount_id' => null,
            'name' => 'No seasonal discount'
        ];
}

function booking_quote(PDO $pdo, float $nightly, string $in, string $out): array {
    $nights = nights_between($in, $out);
    $discount = applicable_discount($pdo, $in, $out);
    $subtotal = $nightly * $nights;
    $discountAmount = round($subtotal * ((float) $discount['percentage'] / 100), 2);
    return [
        'nights' => $nights,
        'subtotal' => $subtotal,
        'percentage' => (float) $discount['percentage'],
        'discount' => $discountAmount,
        'total' => max(0, $subtotal - $discountAmount),
        'discount_name' => $discount['name'],
        'discount_id' => $discount['discount_id'] ?? null
    ];
}

function room_image(?string $path): string {
    return $path ?: 'images/room-placeholder.svg';
}

// Apply before endpoint reads as well as writes.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_check();
}
