<?php
require_once __DIR__ . '/includes/auth.php';
$id = (int) ($_GET['id'] ?? 0);
$s = db()->prepare('SELECT
    *
FROM
    rooms
WHERE
    room_id = ?
    AND active = 1');
$s->execute([$id]);
$room = $s->fetch();
if (!$room) {
    http_response_code(404);
    $pageTitle = 'Room not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><h1>Room not found</h1><a href="rooms.php">Browse rooms</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit();
}
$pageTitle = $room['room_name'] . ' | Serene Shores';
$s = db()->prepare('SELECT
    rv.*,
    u.name
FROM
    reviews rv
    JOIN users u ON u.user_id = rv.user_id
    JOIN bookings b ON b.booking_id = rv.booking_id
WHERE
    b.room_id = ?
ORDER BY
    rv.created_at DESC');
$s->execute([$id]);
$reviews = $s->fetchAll();
$cover = room_image($room['image_path']);
$photos = [
    'images/ocean-view.svg' => 'images/home/ocean-view.jpg',
    'images/garden-suite.svg' => 'images/home/garden-suite.jpg',
    'images/family-room.svg' => 'images/home/family-room.jpg',
    'images/sunset-studio.svg' => 'images/home/sunset-studio.jpg'
];
$photo = $photos[$cover] ?? null;
$galleryViews = [
    [
        'src' => $photo && is_file(__DIR__ . '/' . $photo) ? $photo : $cover,
        'alt' => 'Room view of ' . $room['room_name'],
        'caption' => $room['room_name']
    ]
];
$facilityViewsByCover = [
    'images/ocean-view.svg' => [
        'src' => 'images/gallery/ocean-balcony.jpg',
        'alt' =>
            'A private balcony with two chairs and a small table facing the turquoise Indian Ocean.',
        'caption' => 'Ocean-facing balcony'
    ],
    'images/garden-suite.svg' => [
        'src' => 'images/gallery/garden-terrace.jpg',
        'alt' => 'A shaded terrace with lounge chairs, a small table and lush tropical plants.',
        'caption' => 'Garden terrace'
    ],
    'images/family-room.svg' => [
        'src' => 'images/gallery/family-queen-bed.jpg',
        'alt' => 'A comfortable queen bed with cream linens and a shared bedside table.',
        'caption' => 'Queen-bed detail'
    ],
    'images/sunset-studio.svg' => [
        'src' => 'images/gallery/sunset-kitchenette.jpg',
        'alt' =>
            'A compact kitchenette with a sink, counter, open shelves, kettle and small refrigerator.',
        'caption' => 'Studio kitchenette'
    ]
];
if (isset($facilityViewsByCover[$room['image_path']])) {
    $galleryViews[] = $facilityViewsByCover[$room['image_path']];
}
$additionalViewsByCover = [
    'images/ocean-view.svg' => [
        [
            'src' => 'images/gallery/ocean-interior.jpg',
            'alt' =>
                'Warmly lit Ocean View Deluxe bedroom details with natural wood shutters and soft linens.',
            'caption' => 'Bedroom details'
        ]
    ],
    'images/garden-suite.svg' => [
        [
            'src' => 'images/gallery/garden-sitting.jpg',
            'alt' => 'A quiet Palm Garden Suite sitting area overlooking tropical greenery.',
            'caption' => 'Garden sitting area'
        ]
    ],
    'images/family-room.svg' => [
        [
            'src' => 'images/gallery/family-sitting.jpg',
            'alt' =>
                'A spacious Coastal Family Room interior with a second queen bed and family seating.',
            'caption' => 'Family room detail'
        ]
    ],
    'images/sunset-studio.svg' => [
        [
            'src' => 'images/gallery/sunset-patio.jpg',
            'alt' => 'A Sunset Studio dining corner opening towards a private palm-lined patio.',
            'caption' => 'Dining and patio'
        ]
    ]
];
if (isset($additionalViewsByCover[$room['image_path']])) {
    $galleryViews = array_merge($galleryViews, $additionalViewsByCover[$room['image_path']]);
}
ob_start();
require __DIR__ . '/includes/header.php';
$detailsHeader = ob_get_clean();
// Keep the public Room Details navigation labels aligned with Home and Rooms.
echo str_replace(
    ['>Sign in</a>', '>Create account</a>'],
    ['>Login</a>', '>Register</a>'],
    $detailsHeader
);
?>

<div class="room-stay">
    <nav class="stay-breadcrumb" aria-label="Breadcrumb">
        <a href="index.php">Home</a><span aria-hidden="true">/</span><a href="rooms.php">Rooms</a
        ><span aria-hidden="true">/</span><span aria-current="page"><?= e($room['room_name']) ?></span>
    </nav>
    <section class="detail-layout">
        <div class="detail-gallery">
            <figure class="gallery-main">
                <button
                    type="button"
                    class="gallery-main-open"
                    id="gallery-open-button"
                    aria-label="Open enlarged image: <?= e($galleryViews[0]['caption']) ?>"
                >
                    <img id="gallery-main-image" src="<?= e($galleryViews[0]['src']) ?>" alt="<?= e($galleryViews[0]['alt']) ?>" />
                </button>
                <figcaption id="gallery-caption"><?= e($galleryViews[0]['caption']) ?></figcaption>
            </figure>
            <div class="gallery-thumbs" role="group" aria-label="Room gallery views">
                <?php foreach ($galleryViews as $index => $view): ?><button
                    type="button"
                    class="gallery-thumb<?= $index === 0 ? ' is-selected' : '' ?>"
                    data-gallery-image="<?= e($view['src']) ?>"
                    data-gallery-alt="<?= e($view['alt']) ?>"
                    data-gallery-caption="<?= e($view['caption']) ?>"
                    aria-label="Show view: <?= e($view['caption']) ?>"
                    aria-pressed="<?= $index === 0 ? 'true' : 'false' ?>"
                    tabindex="<?= $index === 0 ? '0' : '-1' ?>"
                >
                    <img src="<?= e($view['src']) ?>" alt="" /><span><?= e($view['caption']) ?></span></button
                ><?php endforeach; ?>
            </div>
        </div>
        <div class="detail-copy">
            <span class="eyebrow"><?= e($room['room_type']) ?> · MIRISSA</span>
            <h1><?= e($room['room_name']) ?></h1>
            <h2><?= money($room['price_per_night']) ?><small> / night</small></h2>
            <p>Comfortably hosts up to <?= (int) $room['max_guests'] ?> guests.</p>
            <a class="button" href="booking.php?room_id=<?= $id ?>">Book This Room →</a
            ><a class="text-link block-link" href="availability.php?room_id=<?= $id ?>"
                >Check dates first →</a
            >
        </div>
    </section>
    <section class="stay-description" aria-labelledby="room-description-title">
        <div>
            <span class="eyebrow">YOUR COASTAL RETREAT</span>
            <h2 id="room-description-title">About this room</h2>
            <p><?= e($room['description']) ?></p>
        </div>
        <div>
            <h2>Facilities &amp; amenities</h2>
            <ul class="stay-amenities">
                <?php foreach (explode(',', $room['facilities']) as $facility): ?>

                <li><span aria-hidden="true">✓</span><?= e(trim($facility)) ?></li>
                <?php endforeach; ?>

            </ul>
        </div>
    </section>
    <section class="section">
        <div class="section-heading">
            <div>
                <h2>Guest <em>reviews</em></h2>
            </div>
        </div>
        <?php if ($reviews): ?>
        <div class="review-grid">
            <?php foreach ($reviews as $review): ?>
            <blockquote class="review-card">
                <div class="stars"><?= str_repeat('★', (int) $review['rating']) ?></div>
                <p>“<?= e($review['review_text']) ?>”</p>
                <footer><?= e($review['name']) ?> <span>· <?= date('M Y', strtotime($review['created_at'])) ?></span></footer>
            </blockquote>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="muted">Reviews from guests who have completed a stay will appear here.</p>
        <?php endif; ?>
    </section>
    <section class="stay-booking" aria-labelledby="stay-booking-title">
        <div>
            <span class="eyebrow">SERENE SHORES · MIRISSA</span>
            <h2 id="stay-booking-title">Your coastal stay starts here.</h2>
            <p><?= e($room['room_name']) ?> · Up to <?= (int) $room['max_guests'] ?> guests</p>
        </div>
        <div class="stay-booking-action">
            <p><strong><?= money($room['price_per_night']) ?></strong><span> per night</span></p>
            <a class="button" href="booking.php?room_id=<?= $id ?>"
                >Book This Room <span aria-hidden="true">→</span></a
            >
        </div>
    </section>
    <div class="lightbox" hidden role="dialog" aria-modal="true" aria-label="Enlarged room image">
        <button type="button" class="lightbox-close" aria-label="Close enlarged image">×</button>
        <figure class="lightbox-figure">
            <img id="lightbox-image" alt="" />
            <figcaption id="lightbox-caption"></figcaption>
        </figure>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

