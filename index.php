<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Serene Shores | A coastal stay in Mirissa';
$rooms = db()
    ->query(
        'SELECT
    r.*,
    (
        SELECT
            AVG(rv.rating)
        FROM
            reviews rv
            JOIN bookings b ON b.booking_id = rv.booking_id
        WHERE
            b.room_id = r.room_id
    ) rating
FROM
    rooms r
WHERE
    r.active = 1
ORDER BY
    r.room_id
LIMIT
    3'
    )
    ->fetchAll();
$reviews = db()
    ->query(
        'SELECT
    rv.rating,
    rv.review_text,
    rv.created_at,
    u.name,
    r.room_name
FROM
    reviews rv
    JOIN users u ON u.user_id = rv.user_id
    JOIN bookings b ON b.booking_id = rv.booking_id
    JOIN rooms r ON r.room_id = b.room_id
ORDER BY
    rv.created_at DESC
LIMIT
    3'
    )
    ->fetchAll();
$homeRoomImages = [
    'images/ocean-view.svg' => 'images/home/ocean-view.jpg',
    'images/garden-suite.svg' => 'images/home/garden-suite.jpg',
    'images/family-room.svg' => 'images/home/family-room.jpg',
    'images/sunset-studio.svg' => 'images/home/sunset-studio.jpg'
];
$isHome = true;
$today = villa_today();
$galleryRooms = db()
    ->query(
        'SELECT
    room_id,
    room_name,
    image_path
FROM
    rooms
WHERE
    active = 1
ORDER BY
    room_id'
    )
    ->fetchAll();
require __DIR__ . '/includes/header.php';
?>

<div class="home-page">
    <section class="home-hero" aria-labelledby="villa-title">
        <img
            class="home-hero-image"
            src="images/home/mirissa-coast.jpg"
            width="1680"
            height="960"
            fetchpriority="high"
            alt="A palm-lined Mirissa bay at sunset, with the sea in the foreground."
        />
        <div class="home-hero-content">
            <span class="villa-location">MIRISSA &middot; SRI LANKA</span>
            <h1 id="villa-title">Wake Up to the Waves <em>of Mirissa</em></h1>
            <p>
                Choose an ocean-view room or a quiet garden suite on Sri Lanka&rsquo;s southern
                coast.
            </p>
            <form class="coast-search" action="availability.php">
                <label
                    >Check-in<input required type="date" name="check_in" min="<?= e($today) ?>" /></label
                ><label
                    >Check-out<input
                        required
                        type="date"
                        name="check_out"
                        min="<?= (new DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d') ?>" /></label
                ><label
                    >Guests<input
                        required
                        type="number"
                        name="guests"
                        min="1"
                        max="10"
                        step="1"
                        value="2" /></label
                ><button class="button">Check availability</button>
            </form>
            <div class="villa-actions">
                <a class="button" href="availability.php"
                    >Book Now <span aria-hidden="true">→</span></a
                >
                <a class="villa-room-link" href="rooms.php">Browse rooms</a>
            </div>
        </div>
        <section class="villa-facilities" aria-labelledby="villa-facilities-title">
            <h2 hidden id="villa-facilities-title">Villa facilities</h2>
            <div class="villa-facilities-list">
                <article class="villa-facility">
                    <svg aria-hidden="true" viewBox="0 0 32 32" fill="none">
                        <path
                            d="M4 22c3-2 5-2 8 0s5 2 8 0 5-2 8 0M4 27c3-2 5-2 8 0s5 2 8 0 5-2 8 0M16 5v11m-6-5 6 5 6-5"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <div>
                        <h3>Ocean view &amp; balcony</h3>
                        <p>Ocean View Deluxe</p>
                    </div>
                </article>
                <article class="villa-facility">
                    <svg aria-hidden="true" viewBox="0 0 32 32" fill="none">
                        <path
                            d="M25 6C14 6 7 10 7 19c0 4 3 7 7 7 9 0 12-9 11-20ZM7 26c3-6 7-10 13-14"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <div>
                        <h3>Garden terrace</h3>
                        <p>Palm Garden Suite</p>
                    </div>
                </article>
                <article class="villa-facility">
                    <svg aria-hidden="true" viewBox="0 0 32 32" fill="none">
                        <path
                            d="M7 12h18v14H7zM5 12h22M11 8h10M11 16v6m5-6v6m5-6v6"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    <div>
                        <h3>Kitchenette</h3>
                        <p>Sunset Studio</p>
                    </div>
                </article>
            </div>
        </section>
    </section>
    <section id="about">
        <h2>About Serene Shores</h2>
        <p>
            Our villa in Mirissa offers ocean balconies and quiet garden terraces within reach of
            Sri Lanka&rsquo;s southern shore.
        </p>
    </section>
    <section class="section home-featured">
        <div class="section-heading">
            <div>
                <span class="eyebrow">ROOMS FOR YOUR STAY</span>
                <h2>Featured <em>rooms.</em></h2>
            </div>
            <a class="text-link" href="rooms.php">See all rooms ↗</a>
        </div>
        <div class="room-grid">
            <?php foreach ($rooms as $room):

                $storedImage = room_image($room['image_path']);
                $homeImage = $homeRoomImages[$storedImage] ?? $storedImage;
                ?>
            <article class="room-card">
                <a class="room-image" href="room_details.php?id=<?= (int) $room['room_id'] ?>"
                    ><img
                        src="<?= e($homeImage) ?>"
                        <?php if ($homeImage !== $storedImage): ?>
                        data-image-fallback="<?= e($storedImage) ?>"
                        <?php endif; ?>
                        alt="<?= e($room['room_name']) ?>"
                    /><span class="room-type"><?= e($room['room_type']) ?></span></a
                >
                <div class="room-card-body">
                    <div class="room-title">
                        <h3><?= e($room['room_name']) ?></h3>
                        <span><?= money($room['price_per_night']) ?><small> / night</small></span>
                    </div>
                    <p><?= e($room['description']) ?></p>
                    <div class="room-card-foot">
                        <span><?= number_format((int) $room['max_guests']) ?> guests · <?= $room['rating'] ? '★ ' . number_format((float) $room['rating'], 1) : 'New stay' ?></span
                        ><a href="room_details.php?id=<?= (int) $room['room_id'] ?>">View room →</a>
                    </div>
                </div>
            </article>
            <?php
            endforeach; ?>
        </div>
    </section>
    <section id="gallery">
        <h2>Gallery</h2>
        <div class="coast-grid">
            <?php foreach ($galleryRooms as $room):
                $cover = room_image(
                    $room['image_path']
                ); ?><a href="room_details.php?id=<?= (int) $room['room_id'] ?>"
                ><img loading="lazy" src="<?= e($homeRoomImages[$cover] ?? $cover) ?>" alt="" /><strong><?= e($room['room_name']) ?></strong></a
            ><?php
            endforeach; ?>
        </div>
    </section>
    <section class="feature-band">
        <div>
            <h2>Explore <em>Mirissa.</em></h2>
            <p>
                Settle into Mirissa’s easy rhythm: a morning swim, a long lunch, and the sunset that
                makes you stay a little longer.
            </p>
            <a href="availability.php" class="button button-light">Plan your stay</a>
        </div>
        <div class="map-card">
            <iframe
                title="Map of Mirissa, Sri Lanka"
                src="https://www.openstreetmap.org/export/embed.html?bbox=80.445%2C5.935%2C80.485%2C5.96&amp;layer=mapnik&amp;marker=5.948%2C80.458"
                loading="lazy"
            ></iframe
            ><a
                target="_blank"
                rel="noopener"
                href="https://www.openstreetmap.org/?mlat=5.948&amp;mlon=80.458#map=15/5.948/80.458"
                >Explore Mirissa map ↗</a
            >
        </div>
    </section>
    <?php if ($reviews): ?>
    <section class="section">
        <div class="section-heading">
            <div>
                <h2>Guest <em>reviews.</em></h2>
            </div>
        </div>
        <div class="review-grid">
            <?php foreach ($reviews as $review): ?>
            <blockquote class="review-card">
                <div class="stars"><?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?></div>
                <p>“<?= e($review['review_text']) ?>”</p>
                <footer><?= e($review['name']) ?> <span>· <?= e($review['room_name']) ?></span></footer>
            </blockquote>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

