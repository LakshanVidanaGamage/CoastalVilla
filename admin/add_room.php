<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$assetPrefix = '../';
$pageTitle = 'Add room | Serene Shores';
$errors = [];
$types = ['Deluxe', 'Suite', 'Family', 'Studio'];
$images = [
    'images/room-placeholder.svg',
    'images/ocean-view.svg',
    'images/garden-suite.svg',
    'images/family-room.svg',
    'images/sunset-studio.svg'
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string) ($_POST['room_name'] ?? ''));
    $type = (string) ($_POST['room_type'] ?? '');
    $desc = trim((string) ($_POST['description'] ?? ''));
    $fac = trim((string) ($_POST['facilities'] ?? ''));
    $rawPrice = $_POST['price_per_night'] ?? '';
    $price = (float) $rawPrice;
    $capacity = valid_guest_count($_POST['max_guests'] ?? '', 1, 10);
    $image = (string) ($_POST['image_path'] ?? 'images/room-placeholder.svg');
    if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
        $errors[] = 'Room name must be 3–120 characters.';
    }
    if (!in_array($type, $types, true)) {
        $errors[] = 'Choose a valid room type.';
    }
    if (mb_strlen($desc) < 20 || strlen($desc) > 65535) {
        $errors[] = 'Add a description of at least 20 characters and at most 65,535 bytes.';
    }
    if (mb_strlen($fac) < 3 || strlen($fac) > 65535) {
        $errors[] = 'List the room facilities using at most 65,535 bytes.';
    }
    if (!preg_match('/\A[0-9]+(?:\.[0-9]{1,2})?\z/', $rawPrice) || $price < 1000 || $price > 1000000) {
        $errors[] = 'Enter a nightly price from LKR 1,000 to 1,000,000.';
    }
    if ($capacity === null) {
        $errors[] = 'Capacity must be between 1 and 10 guests.';
    }
    if (!in_array($image, $images, true)) {
        $errors[] = 'Choose a supplied local image.';
    }
    if (!$errors) {
        $s = db()->prepare('INSERT INTO
    rooms (
        room_name,
        room_type,
        description,
        facilities,
        price_per_night,
        max_guests,
        image_path
    )
VALUES
    (?, ?, ?, ?, ?, ?, ?)');
        $s->execute([$name, $type, $desc, $fac, $price, $capacity, $image]);
        flash('success', 'Room added.');
        redirect('manage_rooms.php');
    }
}
require __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact add-room-intro">
    <span class="eyebrow">ADMIN · ROOM MANAGEMENT</span>
    <h1>Add a <em>New Room</em></h1>
    <p>Expand your collection with a new stay experience.</p>
</section>
<nav class="admin-nav" aria-label="Back navigation">
    <a href="manage_rooms.php">← Back to Manage Rooms</a>
</nav>
<?php if ($errors): ?>
<div class="notice error" role="alert">
    <ul>
        <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form class="form-card form-stack add-room-form" method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
    <fieldset class="add-room-section">
        <legend><span aria-hidden="true">01</span> Room information</legend>
        <p class="add-room-help">Give guests a clear introduction to their stay.</p>
        <div class="admin-form-grid">
            <label
                >Room Name<input name="room_name" required maxlength="120" value="<?= e($_POST['room_name'] ?? '') ?>"
            /></label>
            <label
                >Room Type<select name="room_type">
                    <?php foreach ($types as $type): ?>
                    <option><?= e($type) ?></option>
                    <?php endforeach; ?>
                </select></label
            >
            <label class="wide"
                >Room Description<textarea
                    name="description"
                    minlength="20"
                    required
                    aria-describedby="description-help"
                >
<?= e($_POST['description'] ?? '') ?></textarea
                ><small id="description-help" class="add-room-help"
                    >Use at least 20 characters to describe the room.</small
                ></label
            >
        </div>
    </fieldset>
    <fieldset class="add-room-section">
        <legend><span aria-hidden="true">02</span> Pricing &amp; capacity</legend>
        <p class="add-room-help">
            Set the nightly rate and the number of guests the room can accommodate.
        </p>
        <div class="admin-form-grid">
            <label
                >Price per Night (LKR)<input
                    type="number"
                    name="price_per_night"
                    min="1000"
                    max="1000000"
                    required
                    value="<?= e($_POST['price_per_night'] ?? '') ?>"
                /><small class="add-room-help">LKR 1,000–1,000,000 per night.</small></label
            >
            <label
                >Maximum Guests<input
                    type="number"
                    name="max_guests"
                    min="1"
                    max="10"
                    required
                    value="<?= e($_POST['max_guests'] ?? 2) ?>"
                /><small class="add-room-help">Between 1 and 10 guests.</small></label
            >
        </div>
    </fieldset>
    <fieldset class="add-room-section">
        <legend><span aria-hidden="true">03</span> Facilities</legend>
        <p class="add-room-help">
            Select only the facilities this room offers. You can also edit the list below.
        </p>
        <div class="add-room-facilities" hidden>
            <?php foreach (
                [
                    'King bed',
                    'Queen bed',
                    'Two queen beds',
                    'Ocean view',
                    'Balcony',
                    'Garden terrace',
                    'Sitting area',
                    'Kitchenette',
                    'Private patio',
                    'Wi-Fi',
                    'Air conditioning',
                    'Ensuite bathroom',
                    'Tea station'
                ]
                as $facility
            ): ?>

            <label class="add-room-facility"
                ><input type="checkbox" data-facility="<?= e($facility) ?>" value="<?= e($facility) ?>" /><span
                    ><?= e($facility) ?></span
                ></label
            >
            <?php endforeach; ?>

        </div>
        <label
            >Facilities (comma separated)<textarea
                name="facilities"
                required
                aria-describedby="facilities-help"
            >
<?= e($_POST['facilities'] ?? '') ?></textarea
            ><small id="facilities-help" class="add-room-help"
                >The selected facilities appear here. Keep any additional room facilities separated
                by commas.</small
            ></label
        >
    </fieldset>
    <fieldset class="add-room-section">
        <legend><span aria-hidden="true">04</span> Room image</legend>
        <p class="add-room-help">
            Choose from the existing local illustrations. No upload is required.
        </p>
        <div class="add-room-image-picker">
            <img
                class="add-room-image-preview"
                src="../images/room-placeholder.svg"
                alt="Preview of the selected room cover"
                width="240"
                height="160"
            />
            <label
                >Local image<select name="image_path" aria-describedby="image-help">
                    <?php foreach ($images as $image): ?>
                    <option value="<?= e($image) ?>"><?= e($image) ?></option>
                    <?php endforeach; ?></select
                ><small id="image-help" class="add-room-help"
                    >This image will be used as the room cover.</small
                ></label
            >
        </div>
    </fieldset>
    <div class="add-room-actions">
        <button class="button" type="submit">Add Room <span aria-hidden="true">→</span></button
        ><a class="button button-outline" href="manage_rooms.php">Cancel</a>
    </div>
</form>
<script src="../js/admin-add-room.js?v=<?= filemtime(__DIR__ . '/../js/admin-add-room.js') ?>" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

