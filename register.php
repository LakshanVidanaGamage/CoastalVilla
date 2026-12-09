<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    redirect('index.php');
}
$pageTitle = 'Create an account | Serene Shores';
$fieldErrors = [];
$name = '';
$email = '';
$phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['contact_number'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if (!valid_person_name($name)) {
        $fieldErrors['name'] =
            'Enter a Sinhala or English name between 2 and 120 characters; spaces, hyphens and apostrophes are allowed.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $fieldErrors['email'] = 'Enter a valid email address.';
    }
    if (!valid_contact_number($phone)) {
        $fieldErrors['contact_number'] =
            'Use 7 to 15 digits, spaces, hyphens or parentheses, with an optional plus sign at the start.';
    }
    if (
        strlen($password) < 8 ||
        strlen($password) > 72 ||
        !preg_match('/[A-Za-z]/', $password) ||
        !preg_match('/[0-9]/', $password)
    ) {
        $fieldErrors['password'] =
            'Password must be 8 to 72 bytes and include a letter and a number.';
    }
    if ($password !== $confirm) {
        $fieldErrors['confirm_password'] = 'The passwords do not match.';
    }
    if (!$fieldErrors) {
        $s = db()->prepare('SELECT
    user_id
FROM
    users
WHERE
    email = ?');
        $s->execute([$email]);
        if ($s->fetch()) {
            $fieldErrors['email'] = 'An account with that email already exists.';
        }
    }
    if (!$fieldErrors) {
        $s = db()->prepare("INSERT INTO
    users (name, email, contact_number, password_hash, role)
VALUES
    (?, ?, ?, ?, 'guest')");
        try {
            $s->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $fieldErrors['email'] = 'An account with that email already exists.';
        }
    }
    if (!$fieldErrors) {
        flash('success', 'Your account is ready. Please sign in.');
        redirect('login.php');
    }
}
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= e($pageTitle) ?></title>
        <link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__ . '/css/style.css') ?>" />
        <link rel="stylesheet" href="css/auth.css?v=<?= filemtime(__DIR__ . '/css/auth.css') ?>" />
    </head>
    <body class="auth-screen auth-register">
        <main class="auth-layout">
            <header class="auth-header">
                <a class="auth-brand" href="index.php" aria-label="Serene Shores Home"
                    ><span class="auth-monogram" aria-hidden="true">S</span
                    ><span>Serene Shores<small>MIRISSA · SRI LANKA</small></span></a
                >
            </header>
            <section class="auth-visual" aria-label="An ocean-view room at Serene Shores">
                <img
                    src="images/home/ocean-view.jpg"
                    alt="A light-filled room opening onto a balcony overlooking the ocean."
                    fetchpriority="high"
                />
                <div class="auth-story">
                    <span class="auth-kicker">A LITTLE CLOSER TO THE OCEAN.</span>
                    <h2>Make room <br />for <em>serenity.</em></h2>
                    <p>Ocean mornings. Quiet garden afternoons. Find your own rhythm in Mirissa.</p>
                </div>
                <span class="auth-photo-caption"
                    >SERENE SHORES <span aria-hidden="true">—</span> SOUTHERN COAST, SRI LANKA</span
                >
            </section>
            <section class="auth-content" aria-labelledby="auth-title">
                <div class="auth-form-wrap">
                    <a class="auth-home" href="index.php"
                        ><span aria-hidden="true">↖</span> Back to Home</a
                    >
                    <span class="auth-kicker">YOUR PLACE BY THE SEA</span>
                    <h1 id="auth-title">A stay to <br /><em>call your own.</em></h1>
                    <p class="auth-introduction">
                        Create your account to request a room and keep your coastal stays together.
                    </p>
                    <?php foreach (['success' => 'success', 'error' => 'error'] as $key => $class):
                        if ($msg = flash($key)): ?>
                    <div class="notice <?= $class ?>" role="status"><?= e($msg) ?></div>
                    <?php endif;
                    endforeach; ?>

                    <form method="post" data-validate="register" class="form-stack" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" /><label
                            >Full name<input
                                name="name"
                                autocomplete="name"
                                required
                                minlength="2"
                                maxlength="120"
                                value="<?= e($name) ?>"
                                aria-invalid="<?= isset($fieldErrors['name']) ? 'true' : 'false' ?>"
                            /><small class="field-error" aria-live="polite"
                                ><?= e($fieldErrors['name'] ?? '') ?></small
                            ></label
                        ><label
                            >Email<input
                                type="email"
                                name="email"
                                autocomplete="email"
                                required
                                maxlength="190"
                                value="<?= e($email) ?>"
                                aria-invalid="<?= isset($fieldErrors['email']) ? 'true' : 'false' ?>"
                            /><small class="field-error" aria-live="polite"
                                ><?= e($fieldErrors['email'] ?? '') ?></small
                            ></label
                        ><label
                            >Contact number<input
                                name="contact_number"
                                autocomplete="tel"
                                required
                                value="<?= e($phone) ?>"
                                aria-invalid="<?= isset($fieldErrors['contact_number']) ? 'true' : 'false' ?>"
                            /><small class="field-error" aria-live="polite"
                                ><?= e($fieldErrors['contact_number'] ?? '') ?></small
                            ></label
                        ><label
                            >Password<input
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                required
                                minlength="8"
                                aria-invalid="<?= isset($fieldErrors['password']) ? 'true' : 'false' ?>"
                            /><small class="field-hint"
                                >At least 8 characters, with a letter and a number.</small
                            ><small class="field-error" aria-live="polite"
                                ><?= e($fieldErrors['password'] ?? '') ?></small
                            ></label
                        ><label
                            >Confirm password<input
                                type="password"
                                name="confirm_password"
                                autocomplete="new-password"
                                required
                                aria-invalid="<?= isset($fieldErrors['confirm_password']) ? 'true' : 'false' ?>"
                            /><small class="field-error" aria-live="polite"
                                ><?= e($fieldErrors['confirm_password'] ?? '') ?></small
                            ></label
                        ><button class="button full-width" type="submit">Create account</button>
                    </form>
                    <p class="auth-switch">
                        Already have an account?
                        <a href="login.php">Sign in <span aria-hidden="true">↗</span></a>
                    </p>
                </div>
                <footer class="auth-footnote">
                    Serene Shores · Thoughtful stays beside the southern coast
                </footer>
            </section>
        </main>
        <script src="js/script.js?v=<?= filemtime(__DIR__ . '/js/script.js') ?>" defer></script>
    </body>
</html>
