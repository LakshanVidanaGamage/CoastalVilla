<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    redirect('index.php');
}
$pageTitle = 'Sign in | Serene Shores';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $s = db()->prepare('SELECT
    user_id,
    name,
    email,
    contact_number,
    password_hash,
    role
FROM
    users
WHERE
    email = ?');
    $s->execute([$email]);
    $user = $s->fetch();
    if ($user && strlen($password) <= 72 && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['authenticated_at'] = $_SESSION['last_activity'] = time();
        $_SESSION['user'] = [
            'user_id' => (int) $user['user_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        flash('success', 'Welcome back, ' . $user['name'] . '.');
        if ($user['role'] === 'admin') {
            unset($_SESSION['booking_selection']);
            redirect('admin/dashboard.php');
        }
        $selection = $_SESSION['booking_selection'] ?? null;
        unset($_SESSION['booking_selection']);
        if (is_array($selection) && (int) ($selection['room_id'] ?? 0) > 0) {
            $destination = ['room_id' => (int) $selection['room_id']];
            foreach (['check_in', 'check_out', 'guests'] as $field) {
                if (array_key_exists($field, $selection)) {
                    $destination[$field] = $selection[$field];
                }
            }
            redirect('booking.php?' . http_build_query($destination));
        }
        redirect('index.php');
    }
    $error = 'Email or password was not recognised.';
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
    <body class="auth-screen auth-login">
        <main class="auth-layout">
            <header class="auth-header">
                <a class="auth-brand" href="index.php" aria-label="Serene Shores Home"
                    ><span class="auth-monogram" aria-hidden="true">S</span
                    ><span>Serene Shores<small>MIRISSA · SRI LANKA</small></span></a
                >
            </header>
            <section class="auth-visual" aria-label="Mirissa coastline at sunset">
                <img
                    src="images/home/mirissa-coast.jpg"
                    alt="Palms lining Mirissa bay above the turquoise Indian Ocean."
                    fetchpriority="high"
                />
                <div class="auth-story">
                    <span class="auth-kicker">SLOW DAYS. SALT AIR.</span>
                    <h2>The coast <br />is <em>calling.</em></h2>
                    <p>Your next chapter by the sea begins at Serene Shores.</p>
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
                    <span class="auth-kicker">YOUR COASTAL ESCAPE</span>
                    <h1 id="auth-title">Welcome <em>back.</em></h1>
                    <p class="auth-introduction">
                        Sign in to plan your stay and return to your favourite corner of the coast.
                    </p>
                    <?php foreach (['success' => 'success', 'error' => 'error'] as $key => $class):
                        if ($msg = flash($key)): ?>
                    <div class="notice <?= $class ?>" role="status"><?= e($msg) ?></div>
                    <?php endif;
                    endforeach; ?>
    <?php if ($error): ?>
                    <div class="notice error" role="alert"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="post" class="form-stack">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" /><label
                            >Email<input
                                type="email"
                                name="email"
                                autocomplete="username"
                                required
                                value="<?= e($_POST['email'] ?? '') ?>" /></label
                        ><label
                            >Password<input
                                type="password"
                                name="password"
                                autocomplete="current-password"
                                required /></label
                        ><button class="button full-width">Sign in</button>
                    </form>
                    <p class="auth-switch">
                        New to Serene Shores?
                        <a href="register.php"
                            >Create an account <span aria-hidden="true">↗</span></a
                        >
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
