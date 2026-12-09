<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$assetPrefix = '../';
$pageTitle = 'Manage rooms | Serene Shores';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['room_id'] ?? 0);
    $s = db()->prepare('UPDATE rooms
SET
    active = IF(active = 1, 0, 1)
WHERE
    room_id = ?');
    $s->execute([$id]);
    flash('success', 'Room availability updated.');
    redirect('manage_rooms.php');
}
$rooms = db()
    ->query(
        'SELECT
    *
FROM
    rooms
ORDER BY
    active DESC,
    room_name'
    )
    ->fetchAll();
require __DIR__ . '/../includes/header.php';
?>

<section class="page-intro compact">
    <span class="eyebrow">ADMIN · ROOMS</span>
    <h1>Manage <em>rooms.</em></h1>
    <p>Add, edit, or temporarily hide room listings.</p>
</section>
<div class="admin-page-actions">
    <a class="button" href="add_room.php">Add a Room <span aria-hidden="true">+</span></a
    ><span class="muted">Manage your villa room collection</span>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Room</th>
                <th>Type</th>
                <th>Rate</th>
                <th>Capacity</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rooms as $r): ?>
            <tr>
                <td><strong class="admin-room-name"><?= e($r['room_name']) ?></strong></td>
                <td><?= e($r['room_type']) ?></td>
                <td><?= money($r['price_per_night']) ?></td>
                <td><?= (int) $r['max_guests'] ?></td>
                <td><span class="status <?= $r['active'] ? 'confirmed' : 'cancelled' ?>"><?= $r['active'] ? 'Active' : 'Hidden' ?></span></td>
                <td>
                    <div class="table-actions">
                        <a href="edit_room.php?id=<?= (int) $r['room_id'] ?>">Edit</a>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" /><input
                                type="hidden"
                                name="room_id"
                                value="<?= (int) $r['room_id'] ?>"
                            /><button type="submit" class="button button-outline">
                                <?= $r['active'] ? 'Hide' : 'Show' ?>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

