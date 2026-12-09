<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$assetPrefix = '../';
$pageTitle = 'Manage bookings | Serene Shores';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['booking_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    $pdo = db();

    if ($action === 'confirm') {
        $confirmationError = null;
        try {
            // Get the room ID first so the transaction can lock the room before its current reads.
            $lookup = $pdo->prepare('SELECT
    room_id
FROM
    bookings
WHERE
    booking_id = ?');
            $lookup->execute([$id]);
            $roomId = $lookup->fetchColumn();

            if ($roomId === false) {
                $confirmationError = 'Booking not found.';
            } else {
                $pdo->beginTransaction();
                $roomLock = $pdo->prepare('SELECT
    room_id,
    active,
    max_guests
FROM
    rooms
WHERE
    room_id = ? FOR
UPDATE');
                $roomLock->execute([(int) $roomId]);
                $room = $roomLock->fetch();

                $bookingRead = $pdo->prepare('SELECT
    *
FROM
    bookings
WHERE
    booking_id = ? FOR
UPDATE');
                $bookingRead->execute([$id]);
                $booking = $bookingRead->fetch();

                if (!$booking) {
                    $confirmationError = 'Booking not found.';
                } elseif ((int) $booking['room_id'] !== (int) $roomId) {
                    $confirmationError =
                        'Cannot confirm: the booking room changed. Refresh and try again.';
                } elseif ($booking['booking_status'] !== 'Pending') {
                    $confirmationError =
                        'Cannot confirm: this booking is already ' .
                        $booking['booking_status'] .
                        '.';
                } elseif (!$room) {
                    $confirmationError = 'Cannot confirm: this room no longer exists.';
                } elseif (!(int) $room['active']) {
                    $confirmationError = 'Cannot confirm: this room is hidden.';
                } elseif ((int) $booking['guests_count'] > (int) $room['max_guests']) {
                    $confirmationError =
                        'Cannot confirm: this booking is for ' .
                        (int) $booking['guests_count'] .
                        ' guests, but the room now allows ' .
                        (int) $room['max_guests'] .
                        '.';
                } elseif (
                    booking_conflict(
                        $pdo,
                        (int) $booking['room_id'],
                        $booking['check_in'],
                        $booking['check_out'],
                        $id
                    )
                ) {
                    $confirmationError =
                        'Cannot confirm: another confirmed booking overlaps these dates.';
                }

                if ($confirmationError === null) {
                    $update = $pdo->prepare("UPDATE bookings
SET
    booking_status = 'Confirmed'
WHERE
    booking_id = ?
    AND booking_status = 'Pending'");
                    $update->execute([$id]);
                    if ($update->rowCount() === 1) {
                        $pdo->commit();
                        flash('success', 'Booking confirmed.');
                        redirect('manage_bookings.php');
                    }
                    $confirmationError = 'Cannot confirm: this booking is no longer Pending.';
                }
            }

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $confirmationError = 'Could not update booking. Please try again.';
        }
        if ($confirmationError !== null) {
            $errors[] = $confirmationError;
        }
    } elseif ($action === 'cancel') {
        $s = $pdo->prepare("UPDATE bookings
SET
    booking_status = 'Cancelled'
WHERE
    booking_id = ?
    AND booking_status <> 'Cancelled'");
        $s->execute([$id]);
        flash('success', 'Booking cancelled.');
        redirect('manage_bookings.php');
    } else {
        $errors[] = 'Unknown booking action.';
    }
}
$bookings = db()
    ->query(
        "SELECT
    b.*,
    r.room_name
FROM
    bookings b
    JOIN rooms r ON r.room_id = b.room_id
ORDER BY
    FIELD(
        b.booking_status,
        'Pending',
        'Confirmed',
        'Cancelled'
    ),
    b.booking_date DESC"
    )
    ->fetchAll();
require __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <span class="eyebrow">ADMIN · RESERVATIONS</span>
    <h1>Manage <em>bookings.</em></h1>
    <p>Review requests and confirm only dates that remain available.</p>
</section>
<?php if ($errors): ?>
<div class="notice error"><?php foreach ($errors as $err): ?><?= e($err) ?><br /><?php endforeach; ?></div>
<?php endif; ?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Guest</th>
                <th>Room / dates</th>
                <th>Guests</th>
                <th>Price</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?= e($b['guest_name']) ?><br /><?= e($b['guest_email']) ?><br /><?= e($b['guest_contact']) ?></td>
                <td><?= e($b['room_name']) ?><br /><?= e($b['check_in']) ?> – <?= e($b['check_out']) ?> (<?= $b['nights'] ?> nights)</td>
                <td><?= (int) $b['guests_count'] ?></td>
                <td><?= money($b['total_amount']) ?><br /><small>Discount: <?= money($b['discount_amount']) ?></small></td>
                <td><span class="status <?= strtolower($b['booking_status']) ?>"><?= e($b['booking_status']) ?></span></td>
                <td>
                    <div class="table-actions">
                        <?php if ($b['booking_status'] === 'Pending'): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" /><input
                                type="hidden"
                                name="booking_id"
                                value="<?= $b['booking_id'] ?>"
                            /><input type="hidden" name="action" value="confirm" /><button
                                class="button"
                            >
                                Confirm
                            </button>
                        </form>
                        <?php endif; ?><?php if (
    $b['booking_status'] !== 'Cancelled'
): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" /><input
                                type="hidden"
                                name="booking_id"
                                value="<?= $b['booking_id'] ?>"
                            /><input type="hidden" name="action" value="cancel" /><button
                                class="button button-outline"
                            >
                                Cancel
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?><?php if (!$bookings): ?>
            <tr>
                <td colspan="6">No bookings recorded.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

