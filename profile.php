<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
if (current_user()['role'] !== 'guest') {
    redirect('admin/dashboard.php');
}

$pageTitle = 'My Profile | Serene Shores';
$pdo = db();
$userId = (int) current_user()['user_id'];
$read = $pdo->prepare("SELECT
    name,
    email,
    contact_number
FROM
    users
WHERE
    user_id = ?
    AND role = 'guest'");
$read->execute([$userId]);
$profile = $read->fetch();
if (!$profile) {
    unset($_SESSION['user']);
    redirect('login.php');
}
$fieldErrors = [];
$saveError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['name', 'email', 'contact_number'] as $field) {
        $profile[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $profile['email'] = strtolower($profile['email']);
    if (!valid_person_name($profile['name'])) {
        $fieldErrors['name'] =
            'Use a Sinhala or English name of 2–120 characters. Spaces, hyphens and apostrophes are allowed.';
    }
    if (!filter_var($profile['email'], FILTER_VALIDATE_EMAIL) || strlen($profile['email']) > 190) {
        $fieldErrors['email'] = 'Enter a valid email address of up to 190 characters.';
    }
    if (
        !valid_contact_number($profile['contact_number']) ||
        strlen($profile['contact_number']) > 30
    ) {
        $fieldErrors['contact_number'] =
            'Use 7–15 digits and up to 30 characters, with spaces, hyphens, parentheses or a leading plus sign.';
    }
    if (!$fieldErrors) {
        $duplicate = $pdo->prepare('SELECT
    user_id
FROM
    users
WHERE
    email = ?
    AND user_id <> ?');
        $duplicate->execute([$profile['email'], $userId]);
        if ($duplicate->fetch()) {
            $fieldErrors['email'] = 'This email address is already used by another account.';
        }
    }
    if (!$fieldErrors) {
        try {
            $update = $pdo->prepare("UPDATE users
SET
    name = ?,
    email = ?,
    contact_number = ?
WHERE
    user_id = ?
    AND role = 'guest'");
            $update->execute([
                $profile['name'],
                $profile['email'],
                $profile['contact_number'],
                $userId
            ]);
            foreach ($profile as $field => $value) {
                $_SESSION['user'][$field] = $value;
            }
            flash('success', 'Your profile has been updated.');
            redirect('profile.php');
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                $fieldErrors['email'] = 'This email address is already used by another account.';
            } else {
                $saveError = 'Your profile could not be saved. Please try again.';
            }
        }
    }
}
require __DIR__ . '/includes/header.php';
?>

<section class="page-intro profile-intro">
    <span class="eyebrow">YOUR SERENE SHORES ACCOUNT</span>
    <h1>My <em>Profile</em></h1>
    <p>Manage your personal information and account details.</p>
</section>
<div class="profile-layout">
    <aside class="profile-account">
        <span class="profile-monogram" aria-hidden="true">S</span>
        <h2>Your coastal escape</h2>
        <p>Keep your contact details up to date for your next stay in Mirissa.</p>
        <a href="my_bookings.php">View my bookings →</a>
    </aside>
    <form method="post" class="form-card form-stack profile-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
        <div>
            <h2>Personal information</h2>
            <p class="profile-help">Update your name, email address and phone number.</p>
        </div>
        <?php if ($fieldErrors || $saveError): ?>
        <div class="notice error" role="alert"><?= e($saveError ?: 'Please check the highlighted fields.') ?></div>
        <?php endif; ?>

        <label
            >Full Name<input
                name="name"
                autocomplete="name"
                required
                minlength="2"
                maxlength="120"
                value="<?= e($profile['name']) ?>"
                aria-describedby="profile-name-error"
                <?= $fieldErrors['name'] ?? false ? ' aria-invalid="true"' : '' ?>
            /><span class="field-error" id="profile-name-error"><?= e($fieldErrors['name'] ?? '') ?></span></label
        >
        <label
            >Email Address<input
                type="email"
                name="email"
                autocomplete="email"
                required
                maxlength="190"
                value="<?= e($profile['email']) ?>"
                aria-describedby="profile-email-error"
                <?= $fieldErrors['email'] ?? false ? ' aria-invalid="true"' : '' ?>
            /><span class="field-error" id="profile-email-error"><?= e($fieldErrors['email'] ?? '') ?></span></label
        >
        <label
            >Phone Number<input
                type="tel"
                name="contact_number"
                autocomplete="tel"
                required
                maxlength="30"
                value="<?= e($profile['contact_number']) ?>"
                aria-describedby="profile-phone-error"
                <?= $fieldErrors['contact_number'] ?? false ? ' aria-invalid="true"' : '' ?>
            /><span class="field-error" id="profile-phone-error"><?= e($fieldErrors['contact_number'] ?? '') ?></span></label
        >
        <button type="submit" class="button">Save Profile</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

