<?php
require __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) {
    redirect(dashboard_path($u['role']));
}

$error = '';
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT id, name, role, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Same message for "no such email" and "wrong password", so attackers can't discover accounts.
    if (!$user || !password_verify($password, $user['password_hash'])) {
        $error = 'Incorrect email or password.';
    } else {
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        flash('success', 'Welcome back, ' . $user['name'] . '!');
        // Only follow "next" if it points back into this site.
        if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
            header('Location: ' . $next);
            exit;
        }
        redirect(dashboard_path($user['role']));
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="container auth-wrap">
    <div class="card">
        <h1>Welcome back</h1>
        <p class="muted" style="margin-bottom:1.5rem">Log in to manage your donations or requests.</p>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form" novalidate style="margin-top:1rem">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required autofocus>
            </div>
            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
            <p class="center muted">New to ShareBite? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
        </form>
        <div class="alert alert-info" style="margin-top:1.5rem">
            <strong>Demo accounts</strong> (password <code>password123</code>):<br>
            Donor: <code>donor@sharebite.test</code><br>
            Receiver: <code>receiver@sharebite.test</code>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
