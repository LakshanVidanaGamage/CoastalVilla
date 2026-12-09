<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pageTitle = 'My bookings | Serene Shores';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['booking_id'] ?? 0);

    if ($action === 'cancel') {
        $statement = db()->prepare("UPDATE bookings
SET
    booking_status = 'Cancelled'
WHERE
    booking_id = ?
    AND user_id = ?
    AND booking_status = 'Pending'");
        $statement->execute([$id, current_user()['user_id']]);
        $changed = $statement->rowCount() === 1;
        flash(
            $changed ? 'success' : 'error',
            $changed
                ? 'Your pending booking was cancelled.'
                : 'Only your pending bookings can be cancelled.'
        );
        redirect('my_bookings.php');
    }

    if ($action === 'review' || $action === 'edit_review') {
        $rating = valid_guest_count($_POST['rating'] ?? '', 1, 5);
        $review = trim((string) ($_POST['review_text'] ?? ''));
        $statement = db()->prepare("SELECT
    booking_id
FROM
    bookings
WHERE
    booking_id = ?
    AND user_id = ?
    AND booking_status = 'Confirmed'
    AND check_out < ?");
        $statement->execute([$id, current_user()['user_id'], villa_today()]);

        if (!$statement->fetch()) {
            $errors[] = 'Reviews are available after your confirmed stay has ended.';
        } elseif (
            $rating === null ||
            mb_strlen($review) < 10 ||
            mb_strlen($review) > 1000
        ) {
            $errors[] = 'Choose a 1–5 star rating and write 10–1,000 characters.';
        } else {
            try {
                if ($action === 'edit_review') {
                    $statement = db()->prepare('UPDATE reviews
SET
    rating = ?,
    review_text = ?
WHERE
    booking_id = ?
    AND user_id = ?');
                    $statement->execute([$rating, $review, $id, current_user()['user_id']]);
                } else {
                    $statement = db()->prepare('INSERT INTO
    reviews (user_id, booking_id, rating, review_text)
VALUES
    (?, ?, ?, ?)');
                    $statement->execute([current_user()['user_id'], $id, $rating, $review]);
                }
                flash('success', 'Your review was saved.');
                redirect('my_bookings.php');
            } catch (PDOException $exception) {
                $errors[] = 'A review already exists for this stay.';
            }
        }
    }

    if ($action === 'delete_review') {
        $statement = db()->prepare(
            "DELETE rv FROM reviews rv JOIN bookings b ON b.booking_id=rv.booking_id WHERE rv.booking_id=? AND rv.user_id=? AND b.user_id=? AND b.booking_status='Confirmed' AND b.check_out<?"
        );
        $statement->execute([$id, current_user()['user_id'], current_user()['user_id'], villa_today()]);
        $changed = $statement->rowCount() === 1;
        flash(
            $changed ? 'success' : 'error',
            $changed ? 'Your review was removed.' : 'Review could not be removed.'
        );
        redirect('my_bookings.php');
    }
}

$statement = db()->prepare('SELECT
    b.*,
    r.room_name,
    r.room_type,
    r.image_path,
    rv.review_id,
    rv.rating,
    rv.review_text
FROM
    bookings b
    JOIN rooms r ON r.room_id = b.room_id
    LEFT JOIN reviews rv ON rv.booking_id = b.booking_id
WHERE
    b.user_id = ?
ORDER BY
    b.booking_date DESC');
$statement->execute([current_user()['user_id']]);
$bookings = $statement->fetchAll();

$bookingCounts = ['Pending' => 0, 'Confirmed' => 0, 'Cancelled' => 0];
foreach ($bookings as $booking) {
    if (array_key_exists($booking['booking_status'], $bookingCounts)) {
        $bookingCounts[$booking['booking_status']]++;
    }
}

$photoByCover = [
    'images/ocean-view.svg' => 'images/home/ocean-view.jpg',
    'images/garden-suite.svg' => 'images/home/garden-suite.jpg',
    'images/family-room.svg' => 'images/home/family-room.jpg',
    'images/sunset-studio.svg' => 'images/home/sunset-studio.jpg'
];

require __DIR__ . '/includes/header.php';
?>

<section class="page-intro compact my-bookings-intro" aria-labelledby="my-bookings-title">
    <span class="eyebrow">YOUR STAY, ALL IN ONE PLACE</span>
    <h1 id="my-bookings-title">Your Coastal <em>Memories</em></h1>
    <p>Keep track of your reservations and every moment waiting for you at Serene Shores.</p>
</section>

<?php if ($errors): ?>

<div class="notice error" role="status"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<section class="my-booking-overview" aria-label="Booking overview">
    <article class="my-booking-stat">
        <span>Total bookings</span>
        <strong><?= count($bookings) ?></strong>
    </article>
    <article class="my-booking-stat is-pending">
        <span>Pending</span>
        <strong><?= $bookingCounts['Pending'] ?></strong>
    </article>
    <article class="my-booking-stat is-confirmed">
        <span>Confirmed</span>
        <strong><?= $bookingCounts['Confirmed'] ?></strong>
    </article>
    <article class="my-booking-stat is-cancelled">
        <span>Cancelled</span>
        <strong><?= $bookingCounts['Cancelled'] ?></strong>
    </article>
</section>

<?php if (!$bookings): ?>

<section class="my-bookings-empty" aria-labelledby="empty-bookings-title">
    <img src="images/mirissa-veranda.svg" alt="" loading="lazy" />
    <div>
        <span class="eyebrow">A COASTAL ESCAPE AWAITS</span>
        <h2 id="empty-bookings-title">No stays booked just yet</h2>
        <p>Your next coastal escape is waiting. Discover our rooms and find your perfect stay.</p>
        <a href="rooms.php" class="button">Browse Rooms <span aria-hidden="true">→</span></a>
    </div>
</section>
<?php else: ?>

<section class="my-booking-list" aria-label="Your bookings">
    <?php foreach ($bookings as $booking): ?>
    <?php
    $storedCover = str_replace('\\', '/', room_image($booking['image_path'] ?? null));
    $roomPhoto = $photoByCover[$storedCover] ?? $storedCover;
    if (!is_file(__DIR__ . '/' . $roomPhoto)) {
        $roomPhoto = is_file(__DIR__ . '/' . $storedCover)
            ? $storedCover
            : 'images/room-placeholder.svg';
    }
    $statusClass = strtolower((string) $booking['booking_status']);
    ?>

    <article class="my-booking-card">
        <div class="my-booking-card-main">
            <img
                class="my-booking-photo"
                src="<?= e($roomPhoto) ?>"
                alt="<?= e($booking['room_name']) ?> room"
                loading="lazy"
                <?= $roomPhoto !== $storedCover ? ' data-image-fallback="' . e($storedCover) . '"' : '' ?>
            />
            <div class="my-booking-details">
                <span class="eyebrow">BOOKING #<?= (int) $booking['booking_id'] ?></span>
                <h2><?= e($booking['room_name']) ?></h2>
                <p class="my-booking-room-type"><?= e($booking['room_type']) ?></p>
                <dl class="my-booking-meta">
                    <div>
                        <dt>Stay dates</dt>
                        <dd><?= e(date('M j, Y', strtotime($booking['check_in']))) ?> – <?= e(date('M j, Y', strtotime($booking['check_out']))) ?></dd>
                    </div>
                    <div>
                        <dt>Length of stay</dt>
                        <dd><?= (int) $booking['nights'] ?> <?= (int) $booking['nights'] === 1 ? 'night' : 'nights' ?></dd>
                    </div>
                    <div>
                        <dt>Guests</dt>
                        <dd><?= (int) $booking['guests_count'] ?> <?= (int) $booking['guests_count'] === 1 ? 'guest' : 'guests' ?></dd>
                    </div>
                    <div>
                        <dt>Requested</dt>
                        <dd><?= e(date('M j, Y', strtotime($booking['booking_date']))) ?></dd>
                    </div>
                </dl>
            </div>
            <aside class="my-booking-aside">
                <span class="status <?= e($statusClass) ?>"><?= e($booking['booking_status']) ?></span>
                <p class="my-booking-total">
                    <strong><?= money($booking['total_amount']) ?></strong><span>Total stay price</span>
                </p>
                <?php if ($booking['booking_status'] === 'Pending'): ?>

                <form
                    method="post"
                    data-confirm="Cancel this pending booking request? It will be marked as cancelled."
                >
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                    <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>" />
                    <input type="hidden" name="action" value="cancel" />
                    <button class="button button-outline" type="submit">Cancel request</button>
                </form>
                <?php endif; ?>

            </aside>
        </div>

        <?php if (
            $booking['booking_status'] === 'Confirmed' &&
            $booking['check_out'] < villa_today()
        ): ?>

        <div class="my-booking-review">
            <span class="eyebrow">AFTER YOUR STAY</span>
            <form method="post" class="review-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>" />
                <input type="hidden" name="action" value="<?= $booking['review_id'] ? 'edit_review' : 'review' ?>" />
                <label
                    >Rate your stay
                    <select name="rating" required>
                        <?php for ($i = 5; $i >= 1; $i--): ?>

                        <option value="<?= $i ?>" <?= (int) $booking['rating'] === $i ? 'selected' : '' ?>>
                            <?= $i ?> star<?= $i > 1 ? 's' : '' ?>
                        </option>
                        <?php endfor; ?>

                    </select>
                </label>
                <label
                    >Your review
                    <textarea
                        name="review_text"
                        minlength="10"
                        maxlength="1000"
                        required
                        placeholder="What made your stay memorable?"
                    >
<?= e($booking['review_text'] ?? '') ?></textarea>
                </label>
                <button class="button" type="submit"><?= $booking['review_id'] ? 'Update review' : 'Submit review' ?></button>
            </form>
            <?php if ($booking['review_id']): ?>

            <form method="post" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
                <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>" />
                <input type="hidden" name="action" value="delete_review" />
                <button class="button button-outline" type="submit">Delete review</button>
            </form>
            <?php endif; ?>

        </div>
        <?php endif; ?>

    </article>
    <?php endforeach; ?>

</section>
<?php endif; ?>
    <?php require __DIR__ . '/includes/footer.php'; ?>

