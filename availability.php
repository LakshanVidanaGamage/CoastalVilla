<?php
require_once __DIR__ . '/includes/auth.php';
$today = villa_today();
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    $in = (string) ($_GET['check_in'] ?? '');
    $out = (string) ($_GET['check_out'] ?? '');
    $rawGuests = array_key_exists('guests', $_GET) ? $_GET['guests'] : '2';
    $guests = valid_guest_count($rawGuests, 1, 10);
    $roomId = (int) ($_GET['room_id'] ?? 0);
    if ($guests === null) {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'message' => 'Guest count must be a whole number from 1 to 10.'
        ]);
        exit();
    }
    if (!valid_date($in) || !valid_date($out) || $in < $today || $out <= $in) {
        http_response_code(422);
        echo json_encode([
            'ok' => false,
            'message' => 'Choose a valid future check-in date and a later check-out date.'
        ]);
        exit();
    }
    $sql = "SELECT
    r.room_id,
    r.room_name,
    r.room_type,
    r.description,
    r.facilities,
    r.price_per_night,
    r.max_guests,
    r.image_path
FROM
    rooms r
WHERE
    r.active = 1
    AND r.max_guests >= ?
    AND (
        ? = 0
        OR r.room_id = ?
    )
    AND NOT EXISTS (
        SELECT
            1
        FROM
            bookings b
        WHERE
            b.room_id = r.room_id
            AND b.booking_status = 'Confirmed'
            AND b.check_in < ?
            AND b.check_out > ?
    )
ORDER BY
    r.price_per_night";
    $s = db()->prepare($sql);
    $s->execute([$guests, $roomId, $roomId, $out, $in]);
    echo json_encode(['ok' => true, 'rooms' => $s->fetchAll()]);
    exit();
}
$guestValue = array_key_exists('guests', $_GET)
    ? (is_scalar($_GET['guests'])
        ? (string) $_GET['guests']
        : '')
    : '2';
$pageTitle = 'Availability | Serene Shores';
ob_start();
require __DIR__ . '/includes/header.php';
$availabilityHeader = ob_get_clean();
echo str_replace(
    ['>Sign in</a>', '>Create account</a>'],
    ['>Login</a>', '>Register</a>'],
    $availabilityHeader
);
?>

<section class="availability-hero" aria-labelledby="availability-title">
    <img
        src="images/home/mirissa-coast.jpg"
        alt="Palm-lined Mirissa coast beside the Indian Ocean."
    />
    <div class="availability-hero-copy">
        <span class="eyebrow">SERENE SHORES · MIRISSA</span>
        <h1 id="availability-title">Find Your <em>Perfect Stay</em></h1>
        <p>Choose your dates and discover a peaceful escape beside the southern coast.</p>
    </div>
</section>
<section class="availability-search" aria-labelledby="availability-search-title">
    <div class="availability-search-heading">
        <span class="eyebrow">PLAN YOUR ESCAPE</span>
        <h2 id="availability-search-title">Search available rooms</h2>
        <p>Confirmed stays are excluded automatically. Your search never creates a booking.</p>
    </div>
    <form id="availability-form" class="search-panel" novalidate>
        <input type="hidden" name="ajax" value="1" /><label
            >Check-in<input
                type="date"
                name="check_in"
                required
                min="<?= e($today) ?>"
                value="<?= e($_GET['check_in'] ?? '') ?>" /></label
        ><label
            >Check-out<input
                type="date"
                name="check_out"
                required
                min="<?= e((new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d')) ?>"
                value="<?= e($_GET['check_out'] ?? '') ?>" /><small
                class="field-error"
                id="availability-checkout-message"
                aria-live="polite"
            ></small></label
        ><label
            >Guests<input
                type="number"
                name="guests"
                min="1"
                max="10"
                step="1"
                inputmode="numeric"
                value="<?= e($guestValue) ?>"
                required /><small
                class="field-error"
                id="availability-guests-message"
                aria-live="polite"
            ></small></label
        ><label
            >Room<select name="room_id">
                <option value="0">Any room</option>
                <?php
                $list = db()
                    ->query(
                        'SELECT
    room_id,
    room_name
FROM
    rooms
WHERE
    active = 1'
                    )
                    ->fetchAll();
                foreach ($list as $r): ?>
                <option value="<?= $r['room_id'] ?>" <?= (int) ($_GET['room_id'] ?? 0) === (int) $r['room_id'] ? 'selected' : '' ?>><?= e($r['room_name']) ?></option>
                <?php endforeach;
                ?>
            </select></label
        ><button class="button" type="submit">
            Check availability <span aria-hidden="true">→</span>
        </button>
    </form>
</section>
<section class="availability-results-section" aria-labelledby="availability-results-title">
    <div class="availability-results-heading">
        <span class="eyebrow">ROOMS FOR YOUR DATES</span>
        <h2 id="availability-results-title">Available <em>rooms.</em></h2>
        <p>Choose a room to carry these dates and guests into your booking request.</p>
    </div>
    <div id="availability-results" class="availability-results" aria-live="polite"></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

