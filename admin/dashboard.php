<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$assetPrefix = '../';
$pageTitle = 'Admin dashboard | Serene Shores';
$adminDashboardNav = true;
$pdo = db();

$stats = [
    'rooms' => (int) $pdo
        ->query(
            'SELECT
    COUNT(*)
FROM
    rooms
WHERE
    active = 1'
        )
        ->fetchColumn(),
    'guests' => (int) $pdo
        ->query(
            "SELECT
    COUNT(*)
FROM
    users
WHERE
    role = 'guest'"
        )
        ->fetchColumn(),
    'pending' => (int) $pdo
        ->query(
            "SELECT
    COUNT(*)
FROM
    bookings
WHERE
    booking_status = 'Pending'"
        )
        ->fetchColumn(),
    'confirmed' => (int) $pdo
        ->query(
            "SELECT
    COUNT(*)
FROM
    bookings
WHERE
    booking_status = 'Confirmed'"
        )
        ->fetchColumn(),
    'revenue' => (float) $pdo
        ->query(
            "SELECT
    COALESCE(SUM(total_amount), 0)
FROM
    bookings
WHERE
    booking_status = 'Confirmed'"
        )
        ->fetchColumn(),
    'reviews' => (int) $pdo
        ->query(
            'SELECT
    COUNT(*)
FROM
    reviews'
        )
        ->fetchColumn()
];

$latest = $pdo
    ->query(
        'SELECT
    b.booking_id,
    b.guest_name,
    b.check_in,
    b.check_out,
    b.total_amount,
    b.booking_status,
    r.room_name
FROM
    bookings b
    JOIN rooms r ON r.room_id = b.room_id
ORDER BY
    b.booking_date DESC
LIMIT
    6'
    )
    ->fetchAll();
require __DIR__ . '/../includes/header.php';
?>

<div class="admin-dashboard">
    <section class="dashboard-welcome" aria-labelledby="dashboard-title">
        <div>
            <span class="eyebrow">SERENE SHORES · ADMINISTRATION</span>
            <h1 id="dashboard-title">Welcome back, <em><?= e(current_user()['name'] ?? 'Administrator') ?>.</em></h1>
            <p>
                Your villa at a glance. Review arrivals, room activity and guest requests from one
                place.
            </p>
        </div>
        <span class="dashboard-welcome-mark" aria-hidden="true">S</span>
    </section>

    <section class="dashboard-actions" aria-labelledby="dashboard-actions-title">
        <div class="dashboard-section-heading">
            <div>
                <span class="eyebrow">KEEP THINGS RUNNING</span>
                <h2 id="dashboard-actions-title">Quick actions</h2>
            </div>
        </div>
        <div class="dashboard-action-grid">
            <a class="dashboard-action" href="manage_rooms.php"
                ><span class="dashboard-action-icon" aria-hidden="true">01</span
                ><span
                    ><strong>Manage rooms</strong><small>Review rooms and availability</small></span
                ><span class="dashboard-arrow" aria-hidden="true">→</span></a
            >
            <a class="dashboard-action" href="add_room.php"
                ><span class="dashboard-action-icon" aria-hidden="true">02</span
                ><span><strong>Add a room</strong><small>Expand your room collection</small></span
                ><span class="dashboard-arrow" aria-hidden="true">→</span></a
            >
            <a class="dashboard-action" href="manage_bookings.php"
                ><span class="dashboard-action-icon" aria-hidden="true">03</span
                ><span
                    ><strong>Manage bookings</strong><small>Review guest stay requests</small></span
                ><span class="dashboard-arrow" aria-hidden="true">→</span></a
            >
        </div>
    </section>

    <section class="dashboard-stats" aria-labelledby="dashboard-stats-title">
        <div class="dashboard-section-heading">
            <div>
                <span class="eyebrow">A LIVE OVERVIEW</span>
                <h2 id="dashboard-stats-title">Villa at a glance</h2>
            </div>
        </div>
        <div class="stats-grid">
            <article class="stat-card">
                <span class="stat-icon" aria-hidden="true">R</span><small>ACTIVE ROOMS</small
                ><strong><?= $stats['rooms'] ?></strong>
            </article>
            <article class="stat-card">
                <span class="stat-icon" aria-hidden="true">G</span><small>REGISTERED GUESTS</small
                ><strong><?= $stats['guests'] ?></strong>
            </article>
            <article class="stat-card is-pending">
                <span class="stat-icon" aria-hidden="true">P</span><small>AWAITING REVIEW</small
                ><strong><?= $stats['pending'] ?></strong>
            </article>
            <article class="stat-card is-confirmed">
                <span class="stat-icon" aria-hidden="true">✓</span><small>CONFIRMED STAYS</small
                ><strong><?= $stats['confirmed'] ?></strong>
            </article>
            <article class="stat-card is-revenue">
                <span class="stat-icon" aria-hidden="true">LKR</span><small>CONFIRMED REVENUE</small
                ><strong><?= money($stats['revenue']) ?></strong>
            </article>
            <article class="stat-card">
                <span class="stat-icon" aria-hidden="true">★</span><small>GUEST REVIEWS</small
                ><strong><?= $stats['reviews'] ?></strong>
            </article>
        </div>
    </section>

    <section class="dashboard-recent" aria-labelledby="recent-bookings-title">
        <div class="dashboard-section-heading">
            <div>
                <span class="eyebrow">RECENT ACTIVITY</span>
                <h2 id="recent-bookings-title">Latest requests</h2>
            </div>
            <a class="dashboard-all-link" href="manage_bookings.php"
                >Manage all bookings <span aria-hidden="true">→</span></a
            >
        </div>
        <div
            class="table-wrap dashboard-table-wrap"
            role="region"
            aria-label="Recent bookings"
            tabindex="0"
        >
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th scope="col">Guest</th>
                        <th scope="col">Room</th>
                        <th scope="col">Stay dates</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latest as $b): ?>

                    <tr>
                        <td data-label="Guest">
                            <strong><?= e($b['guest_name']) ?></strong><small>Booking #<?= (int) $b['booking_id'] ?></small>
                        </td>
                        <td data-label="Room"><?= e($b['room_name']) ?></td>
                        <td data-label="Stay dates"><?= e($b['check_in']) ?> – <?= e($b['check_out']) ?></td>
                        <td data-label="Total"><?= money($b['total_amount']) ?></td>
                        <td data-label="Status">
                            <span class="status <?= strtolower($b['booking_status']) ?>"><?= e($b['booking_status']) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
    <?php if (!$latest): ?>
                    <tr>
                        <td class="dashboard-no-bookings" colspan="5">No bookings yet.</td>
                    </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

