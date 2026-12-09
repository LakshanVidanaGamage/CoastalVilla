<?php
require_once __DIR__ . '/includes/auth.php';
if (!current_user() && $_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['room_id'])) {
    $selection = ['room_id' => (int) $_GET['room_id']];
    foreach (['check_in', 'check_out'] as $dateField) {
        if (isset($_GET[$dateField]) && is_scalar($_GET[$dateField])) {
            $selection[$dateField] = substr((string) $_GET[$dateField], 0, 10);
        }
    }
    if (array_key_exists('guests', $_GET)) {
        $rawGuests = is_scalar($_GET['guests']) ? (string) $_GET['guests'] : '';
        $validGuests = valid_guest_count($rawGuests, 1, 10);
        $selection['guests'] = $validGuests === null ? $rawGuests : (string) $validGuests;
    }
    if ($selection['room_id'] > 0) {
        $_SESSION['booking_selection'] = $selection;
        redirect('login.php');
    }
}
require_login();
$roomId = (int) ($_GET['room_id'] ?? ($_POST['room_id'] ?? 0));
$s = db()->prepare('SELECT
    *
FROM
    rooms
WHERE
    room_id = ?
    AND active = 1');
$s->execute([$roomId]);
$room = $s->fetch();
if (!$room) {

    http_response_code(404);
    $pageTitle = 'Choose another room | Serene Shores';
    require __DIR__ . '/includes/header.php';
    ?>
<section class="empty-state">
    <h1>That room is no longer available.</h1>
    <p>Please choose a room and dates to continue.</p>
    <a class="button" href="availability.php">Search availability</a>
</section>
<?php
require __DIR__ . '/includes/footer.php';
exit();

}
$pageTitle = 'Request a booking | Serene Shores';
$errors = [];
$fieldErrors = [];
$quote = null;
$today = villa_today();
$in = (string) ($_POST['check_in'] ?? ($_GET['check_in'] ?? ''));
$out = (string) ($_POST['check_out'] ?? ($_GET['check_out'] ?? ''));
$hasGuestInput =
    $_SERVER['REQUEST_METHOD'] === 'POST'
        ? array_key_exists('guests_count', $_POST)
        : array_key_exists('guests', $_GET);
$rawGuestInput = $hasGuestInput
    ? ($_SERVER['REQUEST_METHOD'] === 'POST'
        ? $_POST['guests_count']
        : $_GET['guests'])
    : '1';
$guestValue = is_scalar($rawGuestInput) ? (string) $rawGuestInput : '';
$guests = valid_guest_count($rawGuestInput, 1, (int) $room['max_guests']);
$selectionNotice = '';
$discountRules = db()
    ->query(
        'SELECT
    start_date,
    end_date,
    percentage
FROM
    seasonal_discounts
WHERE
    active = 1
ORDER BY
    percentage DESC'
    )
    ->fetchAll();
if ($guests === null) {
    $selectionNotice =
        'Guest count must be a whole number from 1 to ' .
        (int) $room['max_guests'] .
        '. Please correct it to continue.';
} elseif ($in !== '' || $out !== '') {
    if (!valid_date($in) || !valid_date($out) || $in < $today || $out <= $in) {
        $selectionNotice =
            'Those dates are no longer valid. Please choose check-in and check-out dates again.';
    } elseif (booking_conflict(db(), $roomId, $in, $out)) {
        $selectionNotice =
            'This room has since been booked for those dates. Please choose new dates or another room.';
    } else {
        $quote = booking_quote(db(), (float) $room['price_per_night'], $in, $out);
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string) ($_POST['guest_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['guest_email'] ?? '')));
    $phone = trim((string) ($_POST['guest_contact'] ?? ''));
    $requests = trim((string) ($_POST['special_requests'] ?? ''));
    if (!valid_person_name($name)) {
        $fieldErrors['guest_name'] =
            'Enter a Sinhala or English name between 2 and 120 characters; spaces, hyphens and apostrophes are allowed.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $fieldErrors['guest_email'] = 'Enter a valid email address.';
    }
    if (!valid_contact_number($phone)) {
        $fieldErrors['guest_contact'] =
            'Use 7 to 15 digits, spaces, hyphens or parentheses, with an optional plus sign at the start.';
    }
    if (!valid_date($in) || $in < $today) {
        $fieldErrors['check_in'] = 'Check-in must be today or a future date.';
    }
    if (!valid_date($out) || $out <= $in) {
        $fieldErrors['check_out'] = 'Check-out must be after check-in.';
    }
    if ($guests === null) {
        $fieldErrors['guests_count'] =
            'Guest count must be a whole number from 1 to ' . (int) $room['max_guests'] . '.';
    }
    if (mb_strlen($requests) > 1000) {
        $errors[] = 'Special requests must be 1,000 characters or fewer.';
    }
    if (!$errors && !$fieldErrors && booking_conflict(db(), $roomId, $in, $out)) {
        $errors[] =
            'This room has a confirmed booking across those dates. Please choose other dates.';
    }
    if (!$errors && !$fieldErrors) {
        $currentRoom = db()->prepare('SELECT
    price_per_night
FROM
    rooms
WHERE
    room_id = ?
    AND active = 1');
        $currentRoom->execute([$roomId]);
        $currentRate = $currentRoom->fetchColumn();
        if ($currentRate === false) {
            $errors[] = 'This room is no longer available for booking.';
        }
    }
    if (!$errors && !$fieldErrors) {
        $quote = booking_quote(db(), (float) $currentRate, $in, $out);
        if ($quote['nights'] > 65535 || $quote['subtotal'] > 99999999.99) {
            $errors[] = 'This stay exceeds the booking limit. Please choose a shorter stay.';
        }
    }
    if (!$errors && !$fieldErrors) {
        $s = db()->prepare("INSERT INTO
    bookings (
        user_id,
        room_id,
        guest_name,
        guest_email,
        guest_contact,
        guests_count,
        special_requests,
        check_in,
        check_out,
        nights,
        subtotal,
        discount_amount,
        total_amount,
        discount_id,
        booking_status
    )
VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        'Pending'
    )");
        $s->execute([
            current_user()['user_id'],
            $roomId,
            $name,
            $email,
            $phone,
            $guests,
            $requests ?: null,
            $in,
            $out,
            $quote['nights'],
            $quote['subtotal'],
            $quote['discount'],
            $quote['total'],
            $quote['discount_id']
        ]);
        flash(
            'success',
            'Booking request received. It is pending until an administrator confirms it.'
        );
        redirect('my_bookings.php');
    }
}
$bookingCover = room_image($room['image_path']);
$bookingPhotoMap = [
    'images/ocean-view.svg' => 'images/home/ocean-view.jpg',
    'images/garden-suite.svg' => 'images/home/garden-suite.jpg',
    'images/family-room.svg' => 'images/home/family-room.jpg',
    'images/sunset-studio.svg' => 'images/home/sunset-studio.jpg'
];
$bookingPhoto = $bookingPhotoMap[$bookingCover] ?? $bookingCover;
$user = current_user();
require __DIR__ . '/includes/header.php';
?>

<section class="booking-intro" aria-labelledby="booking-title">
    <span class="eyebrow">A FEW DETAILS, THEN THE SEA</span>
    <h1 id="booking-title">Your Coastal Escape <em>Begins Here</em></h1>
    <p>Complete your details and get ready for a peaceful stay at Serene Shores.</p>
</section>
<div class="booking-layout">
    <form
        method="post"
        class="form-card form-stack booking-form"
        data-validate="booking"
        data-nightly="<?= e($room['price_per_night']) ?>"
        novalidate
    >
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" /><input
            type="hidden"
            name="room_id"
            value="<?= $roomId ?>"
        /><?php if ($selectionNotice): ?>
        <div class="notice error" role="status">
            <?= e($selectionNotice) ?> <a href="availability.php">Choose new dates</a>
        </div>
        <?php endif; ?><?php if ($errors): ?>
        <div class="notice error">
            <ul>
                <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <h2 class="booking-group-heading">YOUR STAY</h2>
        <div class="two-col">
            <label
                >Check-in<input
                    type="date"
                    name="check_in"
                    required
                    min="<?= e($today) ?>"
                    value="<?= e($in) ?>"
                    aria-invalid="<?= isset($fieldErrors['check_in']) ? 'true' : 'false' ?>"
                /><small class="field-error" aria-live="polite"><?= e($fieldErrors['check_in'] ?? '') ?></small></label
            ><label
                >Check-out<input
                    type="date"
                    name="check_out"
                    required
                    min="<?= e((new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d')) ?>"
                    value="<?= e($out) ?>"
                    aria-invalid="<?= isset($fieldErrors['check_out']) ? 'true' : 'false' ?>"
                /><small class="field-error" id="checkout-message" aria-live="polite"
                    ><?= e($fieldErrors['check_out'] ?? '') ?></small
                ></label
            >
        </div>
        <label
            >Number of guests<input
                type="number"
                name="guests_count"
                min="1"
                max="<?= (int) $room['max_guests'] ?>"
                step="1"
                inputmode="numeric"
                required
                value="<?= e($guestValue) ?>"
                aria-invalid="<?= $guests === null || isset($fieldErrors['guests_count']) ? 'true' : 'false' ?>"
            /><small class="field-error" aria-live="polite"><?= e(
                $fieldErrors['guests_count'] ??
                    ($guests === null ? 'Correct the guest count to continue.' : '')
            ) ?></small></label
        >
        <h2 class="booking-group-heading">GUEST INFORMATION</h2>
        <label
            >Guest name<input
                name="guest_name"
                required
                maxlength="120"
                value="<?= e($_SERVER['REQUEST_METHOD'] === 'POST' ? $name : $user['name']) ?>"
                aria-invalid="<?= isset($fieldErrors['guest_name']) ? 'true' : 'false' ?>"
            /><small class="field-error" aria-live="polite"><?= e($fieldErrors['guest_name'] ?? '') ?></small></label
        ><label
            >Email<input
                type="email"
                name="guest_email"
                required
                maxlength="190"
                value="<?= e($_POST['guest_email'] ?? $user['email']) ?>"
                aria-invalid="<?= isset($fieldErrors['guest_email']) ? 'true' : 'false' ?>"
            /><small class="field-error" aria-live="polite"><?= e($fieldErrors['guest_email'] ?? '') ?></small></label
        ><label
            >Contact number<input
                name="guest_contact"
                required
                value="<?= e($_SERVER['REQUEST_METHOD'] === 'POST' ? $phone : '') ?>"
                aria-invalid="<?= isset($fieldErrors['guest_contact']) ? 'true' : 'false' ?>"
            /><small class="field-error" aria-live="polite"><?= e($fieldErrors['guest_contact'] ?? '') ?></small></label
        >
        <h2 class="booking-group-heading">SPECIAL REQUESTS</h2>
        <label
            >Special requests <span class="muted">(optional)</span
            ><textarea name="special_requests" maxlength="1000"><?= e($_POST['special_requests'] ?? '') ?></textarea></label
        ><button class="button" type="submit">Send booking request</button>
    </form>
    <aside class="quote-card booking-quote">
        <span class="eyebrow">YOUR STAY AT A GLANCE</span>
        <h2><?= e($room['room_name']) ?></h2>
        <p class="booking-nightly"><?= money($room['price_per_night']) ?> <span>per night</span></p>
        <dl class="booking-stay-details">
            <div>
                <dt>Check-in</dt>
                <dd id="quote-check-in"><?= e($in ?: 'Choose a date') ?></dd>
            </div>
            <div>
                <dt>Check-out</dt>
                <dd id="quote-check-out"><?= e($out ?: 'Choose a date') ?></dd>
            </div>
            <div>
                <dt>Guests</dt>
                <dd id="quote-guests"><?= $guests === null ? 'Review guest count' : (int) $guests ?></dd>
            </div>
        </dl>
        <p class="booking-night-count">
            <span><span id="quote-nights"><?= $quote['nights'] ?? 0 ?></span> nights</span
            ><span><?= money($room['price_per_night']) ?> / night</span>
        </p>
        <div class="quote-row">
            <span>Subtotal</span><strong id="quote-subtotal"><?= money($quote['subtotal'] ?? 0) ?></strong>
        </div>
        <div class="quote-row">
            <span>Seasonal discount <span id="quote-discount-label"><?= $quote ? e($quote['percentage']) . '%' : '' ?></span></span
            ><strong id="quote-discount">− <?= money($quote['discount'] ?? 0) ?></strong>
        </div>
        <div class="quote-total">
            <span>Estimated total</span><strong id="quote-total"><?= money($quote['total'] ?? 0) ?></strong>
        </div>
        <small
            >Final amount is recalculated on the server when you send your request. Requests are
            pending until confirmed by an administrator.</small
        >
    </aside>
</div>
<script type="application/json" id="booking-room-photo">
    <?= json_encode($bookingPhoto, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
</script>
<script type="application/json" id="seasonal-discount-rules">
    <?= json_encode($discountRules, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>

