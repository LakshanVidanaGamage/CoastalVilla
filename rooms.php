<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Rooms | Serene Shores';
$where = ['active=1'];
$args = [];
if (!empty($_GET['type'])) {
    $where[] = 'room_type=?';
    $args[] = $_GET['type'];
}
if (isset($_GET['max_price']) && is_numeric($_GET['max_price']) && (float) $_GET['max_price'] > 0) {
    $where[] = 'price_per_night<=?';
    $args[] = (float) $_GET['max_price'];
}
if (isset($_GET['guests']) && ctype_digit((string) $_GET['guests']) && (int) $_GET['guests'] > 0) {
    $where[] = 'max_guests>=?';
    $args[] = (int) $_GET['guests'];
}
if (!empty($_GET['facility'])) {
    $where[] = 'facilities LIKE ?';
    $args[] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], trim($_GET['facility'])) . '%';
}
$stmt = db()->prepare(
    'SELECT
    *
FROM
    rooms
WHERE ' .
        implode(' AND ', $where) .
        ' ORDER BY price_per_night'
);
$stmt->execute($args);
$rooms = $stmt->fetchAll();
$catalogueImages = [
    'images/ocean-view.svg' => 'images/home/ocean-view.jpg',
    'images/garden-suite.svg' => 'images/home/garden-suite.jpg',
    'images/family-room.svg' => 'images/home/family-room.jpg',
    'images/sunset-studio.svg' => 'images/home/sunset-studio.jpg'
];
// Match Home's public labels without changing navigation on other pages.
ob_start();
require __DIR__ . '/includes/header.php';
$roomsHeader = ob_get_clean();
echo str_replace(
    ['>Sign in</a>', '>Create account</a>'],
    ['>Login</a>', '>Register</a>'],
    $roomsHeader
);
?>
<link rel="stylesheet" href="css/rooms.css?v=<?= filemtime(__DIR__ . '/css/rooms.css') ?>" />
<section class="rooms-catalogue coastal-catalogue" aria-labelledby="rooms-title">
    <header class="catalogue-intro">
        <img
            src="images/home/mirissa-coast.jpg"
            alt="The palm-lined Mirissa coastline and turquoise ocean."
            fetchpriority="high"
        />
        <div>
            <span class="eyebrow">STAY BY THE SOUTHERN COAST</span>
            <h1 id="rooms-title">Find your place<br /><em>by the sea.</em></h1>
            <p>
                Ocean balconies, garden hideaways and room to slow down. Discover your corner of
                Serene Shores.
            </p>
        </div>
    </header>
    <section class="catalogue-filters" aria-label="Filter rooms">
        <form class="filter-bar" method="get">
            <label
                >Room type<select name="type">
                    <option value="">All room types</option>
                    <?php foreach (['Deluxe', 'Suite', 'Family', 'Studio'] as $type): ?>
                    <option <?= ($_GET['type'] ?? '') === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select></label
            ><label
                >Max nightly price<input
                    type="number"
                    name="max_price"
                    min="1"
                    placeholder="Any price"
                    value="<?= e($_GET['max_price'] ?? '') ?>" /></label
            ><label
                >Guests<input
                    type="number"
                    name="guests"
                    min="1"
                    max="10"
                    placeholder="Any"
                    value="<?= e($_GET['guests'] ?? '') ?>" /></label
            ><label
                >Facility<input
                    name="facility"
                    placeholder="e.g. balcony"
                    value="<?= e($_GET['facility'] ?? '') ?>" /></label
            ><button class="button" type="submit">Filter rooms</button
            ><a class="text-link" href="rooms.php">Clear</a>
        </form>
    </section>
    <?php if ($rooms): ?>

    <div class="catalogue-results-heading">
        <h2>Rooms <em>&amp; suites</em></h2>
        <p><?= count($rooms) ?> <?= count($rooms) === 1 ? 'room' : 'rooms' ?> to explore</p>
    </div>
    <div class="room-grid">
        <?php foreach ($rooms as $room):

            $cover = room_image($room['image_path']);
            $photo = $catalogueImages[$cover] ?? null;
            ?>

        <article class="room-card">
            <a class="room-image" href="room_details.php?id=<?= (int) $room['room_id'] ?>">
                <img
                    src="<?= e($photo ?? $cover) ?>"
                    <?php if ($photo): ?>onerror="this.onerror=null;this.src=this.dataset.cover"
                    data-cover="<?= e($cover) ?>"
                    <?php endif; ?>
                    alt="<?= e($room['room_name']) ?>"
                />
                <span class="room-type"><?= e($room['room_type']) ?></span>
            </a>
            <div class="room-card-body">
                <div class="room-title"><h2><?= e($room['room_name']) ?></h2></div>
                <span class="catalogue-capacity">Up to <?= (int) $room['max_guests'] ?> guests</span>
                <p class="catalogue-description"><?= e($room['description']) ?></p>
                <p class="facilities"><?= e($room['facilities']) ?></p>
                <div class="catalogue-card-end">
                    <p class="catalogue-price">
                        <strong><?= money($room['price_per_night']) ?></strong><span>per night</span>
                    </p>
                    <div class="catalogue-actions">
                        <a
                            class="button button-outline"
                            href="room_details.php?id=<?= (int) $room['room_id'] ?>"
                            aria-label="View details for <?= e($room['room_name']) ?>"
                            >View Details</a
                        >
                        <a
                            class="button"
                            href="booking.php?room_id=<?= (int) $room['room_id'] ?>"
                            aria-label="Book <?= e($room['room_name']) ?>"
                            >Book Now <span aria-hidden="true">→</span></a
                        >
                    </div>
                </div>
            </div>
        </article>
        <?php
        endforeach; ?>

    </div>
    <?php else: ?>

    <div class="empty-state">
        <h2>No rooms match those filters.</h2>
        <p>Try a higher nightly price or remove a filter.</p>
        <a class="button" href="rooms.php">Show all rooms</a>
    </div>
    <?php endif; ?>

</section>
<?php require __DIR__ . '/includes/footer.php'; ?>

